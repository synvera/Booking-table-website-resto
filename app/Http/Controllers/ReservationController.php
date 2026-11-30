<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStageOneRequest;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use App\Models\RestaurantTable;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index()
    {
        return view('landing');
    }

    public function stageOne(Request $request)
    {
        $reservationId = session('reservation_id');
        $reservation = null;

        if ($reservationId) {
            $reservation = Reservation::where('id', $reservationId)
                ->where('status', 'draft')
                ->first();
        }

        return view('stages.stage-1', compact('reservation'));
    }

    public function storeStageOne(StoreStageOneRequest $request)
    {
        $validated = $request->validated();
        $reservationId = session('reservation_id');
        $reservation = null;

        if ($reservationId) {
            $reservation = Reservation::where('id', $reservationId)
                ->where('status', 'draft')
                ->first();
        }

        if ($reservation) {
            $reservation->update([
                'party_size' => $validated['party_size'],
                'reservation_date' => $validated['date'],
                'reservation_time' => $validated['time'],
                'table_number' => null,
                'area_preference' => null,
            ]);
        } else {
            $reservation = Reservation::create([
                'party_size' => $validated['party_size'],
                'reservation_date' => $validated['date'],
                'reservation_time' => $validated['time'],
                'status' => 'draft',
            ]);

            session(['reservation_id' => $reservation->id]);
        }

        // SIMPAN KE ARRAY HISTORY AGAR TIDAK HILANG SAAT BUAT PESANAN BARU
        $history = session('reservation_history', []);
        if (! in_array($reservation->id, $history)) {
            session()->push('reservation_history', $reservation->id);
        }

        return redirect()->route('reservation.stage2');
    }

    public function stageTwo()
    {
        $reservationId = session('reservation_id');
        $reservation = Reservation::find($reservationId);

        if (! $reservation || $reservation->status !== 'draft') {
            return redirect()->route('reservation.stage1');
        }

        // array no table {#96a, 10} {#96a,10}
        $tablePositions = [
            '1' => [13.18, 12.66], '2' => [27.58, 12.66], '3' => [39.81, 12.66],
            '4' => [49.86, 12.66], '5' => [63.18, 12.66], '6' => [81.93, 14.64],
            '7' => [82.88, 29.50], '8' => [82.88, 42.47], '9' => [83.02, 53.87],
            '10' => [83.02, 66.42], '11' => [83.15, 77.62], '12' => [56.66, 35.15],
            '13' => [36.14, 35.25], '14' => [36.14, 55.75], '15' => [56.52, 55.75],
            '16' => [56.52, 71.44], '17' => [36.14, 71.44], '18' => [39.95, 88.28],
            '19' => [18.61, 84.73], '20' => [14.81, 68.62], '21' => [14.81, 54.39],
            '22' => [14.67, 27.51],
        ];

        $tablesByNumber = RestaurantTable::whereIn('table_number', array_keys($tablePositions))
            ->get()
            ->keyBy('table_number');

        $requestedStart = Carbon::parse($reservation->reservation_date.' '.$reservation->reservation_time);
        $requestedEnd = $requestedStart->copy()->addHours(5); // Durasi 5 Jam

        // KEDALUWARSAKAN PESANAN LAMA YANG GAGAL BAYAR (> 15 MENIT) AGAR MEJA KEMBALI HIJAU
        Reservation::where('status', 'pending_payment')
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'expired', 'deposit_status' => 'failed']);

        // AMBIL DATA MEJA YANG SIBUK (PERBAIKAN SQLITE DATE CHECK)
        $existingReservations = Reservation::whereNotNull('table_number')
            ->where('id', '!=', $reservation->id)
            ->whereIn('status', ['draft', 'pending_payment', 'confirmed'])
            ->where(function ($query) {
                // Kecualikan draft yang sudah lebih dari 15 menit agar tidak menghalangi meja
                $query->whereIn('status', ['pending_payment', 'confirmed'])
                    ->orWhere(function ($q) {
                        $q->where('status', 'draft')
                            ->where('updated_at', '>=', now()->subMinutes(15));
                    });
            })
            ->get();

        $busyTables = [];
        foreach ($existingReservations as $exist) {
            $existStart = Carbon::parse($exist->reservation_date.' '.$exist->reservation_time);
            $existEnd = $existStart->copy()->addHours(5); // Sesuaikan dengan batas 5 Jam

            if ($existStart < $requestedEnd && $existEnd > $requestedStart) {
                $busyTables[$exist->table_number] = $exist->status;
            }
        }

        return view('stages.stage-2', compact('reservation', 'tablePositions', 'tablesByNumber', 'busyTables'));
    }

    public function storeStageTwo(Request $request)
    {
        $request->validate([
            'table_number' => ['required', 'string'],
        ], [
            'table_number.required' => 'Pilih meja sebelum melanjutkan.',
        ]);

        $reservationId = session('reservation_id');
        $reservation = Reservation::findOrFail($reservationId);

        $table = RestaurantTable::where('table_number', $request->table_number)
            ->where('is_active', true)
            ->where('seats', '>=', $reservation->party_size)
            ->first();

        if (! $table) {
            return back()->withErrors(['table_number' => 'Meja tidak tersedia atau kapasitas tidak mencukupi.']);
        }

        $requestedStart = Carbon::parse($reservation->reservation_date.' '.$reservation->reservation_time);
        $requestedEnd = $requestedStart->copy()->addHours(5); // 5 Jam

        // Cek kembali ketersediaan untuk mencegah 2 orang menekan simpan meja di detik yang sama
        $isOccupied = Reservation::where('table_number', $table->table_number)
            ->where('id', '!=', $reservation->id)
            ->whereIn('status', ['draft', 'pending_payment', 'confirmed'])
            ->where(function ($query) {
                $query->whereIn('status', ['pending_payment', 'confirmed'])
                    ->orWhere(function ($q) {
                        $q->where('status', 'draft')
                            ->where('updated_at', '>=', now()->subMinutes(15));
                    });
            })
            ->get()
            ->contains(function ($exist) use ($requestedStart, $requestedEnd) {
                $existStart = Carbon::parse($exist->reservation_date.' '.$exist->reservation_time);
                $existEnd = $existStart->copy()->addHours(5);

                return $existStart < $requestedEnd && $existEnd > $requestedStart;
            });

        if ($isOccupied) {
            return back()->withErrors(['table_number' => 'Meja tersebut baru saja dipesan. Silakan pilih meja lain.']);
        }

        $reservation->update([
            'table_number' => $table->table_number,
            'area_preference' => $table->area_name,
        ]);

        return redirect()->route('reservation.stage3');
    }

    public function stageThree()
    {
        $reservationId = session('reservation_id');
        $reservation = Reservation::find($reservationId);

        if (! $reservation || $reservation->status !== 'draft') {
            return redirect()->route('reservation.stage1');
        }
        if (! $reservation->table_number) {
            return redirect()->route('reservation.stage2');
        }

        return view('stages.stage-3', compact('reservation'));
    }

    public function storeStageThree(Request $request)
    {
        $request->validate([
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'regex:/^\+?[0-9().\s-]{7,30}$/'],
            'customer_email' => ['nullable', 'email', 'max:254'],
        ], [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_name.string' => 'Nama lengkap harus berupa teks.',
            'customer_name.max' => 'Nama lengkap maksimal 150 karakter.',
            'customer_phone.required' => 'Nomor telepon atau WhatsApp wajib diisi.',
            'customer_phone.string' => 'Nomor telepon harus berupa teks.',
            'customer_phone.regex' => 'Format nomor telepon atau WhatsApp tidak valid.',
            'customer_email.email' => 'Format alamat surel tidak valid.',
            'customer_email.max' => 'Alamat surel maksimal 254 karakter.',
        ]);

        $reservationId = session('reservation_id');
        $reservation = Reservation::findOrFail($reservationId);

        $reservation->update([
            'customer_name' => trim($request->customer_name),
            'customer_phone' => trim($request->customer_phone),
            'customer_email' => $request->customer_email ? trim($request->customer_email) : null,
        ]);

        return redirect()->route('reservation.stage4');
    }

    public function stageFour()
    {
        $reservationId = session('reservation_id');
        $reservation = Reservation::find($reservationId);

        if (! $reservation || $reservation->status !== 'draft' || ! $reservation->table_number || ! $reservation->customer_name) {
            return redirect()->route('reservation.stage1');
        }

        return view('stages.stage-4', compact('reservation'));
    }

    public function storeStageFour(Request $request)
    {
        $request->validate(['special_requests' => ['nullable', 'string', 'max:2000']], [
            'special_requests.string' => 'Permintaan khusus harus berupa teks.',
            'special_requests.max' => 'Permintaan khusus maksimal 2.000 karakter.',
        ]);

        $reservationId = session('reservation_id');
        $reservation = Reservation::findOrFail($reservationId);

        $reservation->update([
            'special_requests' => $request->special_requests ? trim($request->special_requests) : null,
        ]);

        return redirect()->route('reservation.stage5');
    }

    public function stageFive()
    {
        $reservationId = session('reservation_id');
        $reservation = Reservation::find($reservationId);

        if (! $reservation || ! $reservation->table_number || ! $reservation->customer_name) {
            return redirect()->route('reservation.stage1');
        }

        $depositAmount = (int) env('RESTAURANT_DEPOSIT_AMOUNT', 100000);
        $isSubmitted = in_array($reservation->status, ['pending_payment', 'confirmed', 'expired']);

        return view('stages.stage-5', compact('reservation', 'depositAmount', 'isSubmitted'));
    }

    public function storeStageFive(Request $request, MidtransService $midtransService)
    {
        $request->validate(['confirm_reservation' => ['required', 'accepted']], [
            'confirm_reservation.required' => 'Anda harus menyetujui detail reservasi dan ketentuannya.',
            'confirm_reservation.accepted' => 'Anda harus menyetujui detail reservasi dan ketentuannya.',
        ]);

        $reservationId = session('reservation_id');
        $reservation = Reservation::findOrFail($reservationId);
        $depositAmount = (int) env('RESTAURANT_DEPOSIT_AMOUNT', 100000);

        if ($reservation->status === 'draft') {
            $reservation->update([
                'status' => 'pending_payment',
                'deposit_amount' => $depositAmount,
                'deposit_status' => 'pending',
            ]);
        }

        try {
            $redirectUrl = $midtransService->startOrResumePayment($reservation, $depositAmount);

            return redirect()->away($redirectUrl);
        } catch (\Exception $e) {
            report($e);

            return back()->withErrors([
                'midtrans' => 'Pembayaran belum dapat diproses. Silakan coba lagi. Jika kendala berlanjut, hubungi pihak restoran.',
            ]);
        }
    }

    public function history(Request $request, MidtransService $midtransService)
    {
        $errors = [];
        $historyIds = session('reservation_history', []);

        // Cek Callback dari Midtrans
        if ($request->has('order_id')) {
            $orderId = $request->query('order_id');

            // Ekstrak ID reservasi dari format 'booking-{id}-xxxxx' agar tidak hilang dari array sesi
            if (preg_match('/^booking-(\d+)-/', $orderId, $matches)) {
                $resId = (int) $matches[1];
                if (! in_array($resId, $historyIds)) {
                    $historyIds[] = $resId;
                    session(['reservation_history' => $historyIds]);
                }
            }

            $paymentRecord = ReservationPayment::where('order_id', $orderId)->first();

            if ($paymentRecord) {
                try {
                    $statusResponse = $midtransService->apiRequest('GET', '/v2/'.rawurlencode($orderId).'/status');
                    $transactionStatus = $statusResponse['transaction_status'] ?? '';

                    if (in_array($transactionStatus, ['settlement', 'capture'])) {
                        $paymentRecord->update(['status' => $transactionStatus]);
                        $paymentRecord->reservation->update([
                            'status' => 'confirmed',
                            'deposit_status' => 'paid',
                        ]);
                    } elseif (in_array($transactionStatus, ['deny', 'cancel', 'expire'])) {
                        $paymentRecord->update(['status' => $transactionStatus]);
                        $paymentRecord->reservation->update(['status' => 'expired', 'deposit_status' => 'failed']);
                    }
                } catch (\Exception $e) {
                    $errors[] = 'Gagal memverifikasi status pembayaran.';
                }
            }
        }

        // Auto-expire pesanan gantung lama
        Reservation::where('status', 'pending_payment')
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'expired', 'deposit_status' => 'failed']);

        // Tarik semua history milik browser (sesi) ini yang tabelnya sudah dipilih
        $reservations = Reservation::whereNotNull('table_number')
            ->whereIn('id', $historyIds)
            ->latest('created_at')
            ->get();

        return view('history', compact('reservations', 'errors'));
    }
}
