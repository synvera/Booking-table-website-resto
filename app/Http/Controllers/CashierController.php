<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use Illuminate\Http\Request;

class CashierController extends Controller
{
    // Mengambil password dari environment (default: kasir2026)
    protected function getCashierPassword(): string
    {
        return env('RESTAURANT_CASHIER_PASSWORD', 'kasir2026');
    }

    // Mengecek apakah kasir sudah login
    protected function isAuthenticated(): bool
    {
        return session('cashier_authenticated', false) === true;
    }

    public function index(Request $request)
    {
        $isAuthenticated = $this->isAuthenticated();

        $notice = session('cashier_notice', '');
        session()->forget('cashier_notice');
        $bookings = collect();
        $reservations = collect();
        $bookingUpdatesSnapshot = [];

        if ($isAuthenticated) {
            // Ambil SEMUA pesanan yang sudah memilih meja tanpa membuang status gantung lama secara agresif
            $bookings = Reservation::whereNotNull('table_number')
                ->latest('created_at')
                ->latest('id')
                ->get();

            // Samakan variabel $reservations dengan $bookings
            $reservations = $bookings;

            // Format data untuk pengecekan notifikasi real-time (Polling)
            $bookingUpdatesSnapshot = $bookings->map(function ($booking) {
                return [
                    'id' => (string) $booking->id,
                    'status' => (string) $booking->status,
                    'updated_at' => (string) $booking->updated_at,
                ];
            })->toArray();
        }

        return view('cashier', compact('isAuthenticated', 'notice', 'bookings', 'reservations', 'bookingUpdatesSnapshot'));
    }

    // Endpoint API untuk mengecek pembaruan data secara real-time (Polling JSON)
    public function checkUpdates()
    {
        if (! $this->isAuthenticated()) {
            return response()->json(['error' => 'Kasir harus masuk terlebih dahulu.'], 401);
        }

        $bookings = Reservation::select('id', 'status', 'updated_at')
            ->whereNotNull('table_number')
            ->get();

        return response()->json(['bookings' => $bookings]);
    }

    // Menangani aksi POST (Login, Logout, Hapus)
    public function action(Request $request)
    {
        $action = $request->input('action');

        if ($action === 'login') {
            if ($request->input('password') === $this->getCashierPassword()) {
                session(['cashier_authenticated' => true]);
                session()->regenerate();

                return redirect()->route('cashier.index');
            }

            return back()->withErrors(['password' => 'Kata sandi salah.']);
        }

        if ($action === 'logout') {
            session()->forget('cashier_authenticated');
            session()->regenerate();

            return redirect()->route('cashier.index');
        }

        if ($action === 'delete' && $this->isAuthenticated()) {
            $reservationIds = $request->input('reservation_ids', []);
            $password = $request->input('verification_password');

            if (empty($reservationIds)) {
                return back()->withErrors(['delete' => 'Pilih setidaknya satu reservasi yang valid.']);
            }

            if ($password !== $this->getCashierPassword()) {
                return back()->withErrors(['delete' => 'Kata sandi verifikasi salah. Tidak ada reservasi yang dihapus.']);
            }

            $deletedCount = Reservation::whereIn('id', $reservationIds)->delete();

            if ($deletedCount > 0) {
                $notice = $deletedCount === 1
                    ? 'Reservasi berhasil dihapus dan mejanya kini tersedia.'
                    : "{$deletedCount} reservasi berhasil dihapus dan meja-mejanya kini tersedia.";
                session(['cashier_notice' => $notice]);
            } else {
                return back()->withErrors(['delete' => 'Tidak ada reservasi aktif yang dapat dihapus.']);
            }

            return redirect()->route('cashier.index');
        }

        return back()->withErrors(['action' => 'Tindakan ini tidak tersedia.']);
    }
}
