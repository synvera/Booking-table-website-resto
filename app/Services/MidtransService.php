<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationPayment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Exception;
use RuntimeException;

class MidtransService
{
    protected string $serverKey;
    protected bool $isProduction;
    protected string $apiBaseUrl;

    public function __construct()
    {
        $this->serverKey = env('MIDTRANS_SERVER_KEY', '');
        $this->isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
        
        if (empty($this->serverKey)) {
            throw new RuntimeException('Midtrans Server Key belum dikonfigurasi di file .env.');
        }

        $this->apiBaseUrl = $this->isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    /**
     * Mengirim API request manual ke Midtrans dengan HTTP Client Laravel
     */
    public function apiRequest(string $method, string $path, ?array $payload = null): array
    {
        $url = $this->apiBaseUrl . $path;
        $authHeader = 'Basic ' . base64_encode($this->serverKey . ':');

        $request = Http::withHeaders([
            'Accept'        => 'application/json',
            'Authorization' => $authHeader,
            'Content-Type'  => 'application/json',
        ])->timeout(30);

        $response = match (strtoupper($method)) {
            'POST' => $request->post($url, $payload),
            'GET'  => $request->get($url),
            default => throw new RuntimeException('HTTP Method tidak didukung.'),
        };

        if ($response->failed()) {
            if ($response->status() === 401) {
                throw new RuntimeException('Midtrans menolak Server Key. Pastikan Server Key di .env valid.', 401);
            }
            $msg = $response->json('status_message') ?? 'Permintaan pembayaran ditolak.';
            throw new RuntimeException('Midtrans Error (' . $response->status() . '): ' . $msg, $response->status());
        }

        return $response->json();
    }

    /**
     * Menyiapkan atau melanjutkan transaksi pembayaran Snap
     */
    public function startOrResumePayment(Reservation $reservation, int $amount): string
    {
        if ($reservation->status !== 'pending_payment' && $reservation->status !== 'draft') {
            throw new RuntimeException('Reservasi ini tidak dalam status menunggu pembayaran.');
        }

        // Tandai pembayaran gantung lama sebagai failed (> 10 menit)
        ReservationPayment::where('reservation_id', $reservation->id)
            ->where('status', 'creating')
            ->where('created_at', '<', now()->subMinutes(10))
            ->update(['status' => 'failed']);

        // Cek jika sudah ada sesi payment aktif
        $activePayment = ReservationPayment::where('reservation_id', $reservation->id)
            ->whereIn('status', ['creating', 'pending'])
            ->latest('id')
            ->first();

        if ($activePayment) {
            if ($activePayment->status === 'pending' && !empty($activePayment->redirect_url)) {
                return $activePayment->redirect_url;
            }
        }

        // Buat Order ID Baru
        $orderId = 'booking-' . $reservation->id . '-' . bin2hex(random_bytes(8));

        $paymentRecord = ReservationPayment::create([
            'reservation_id' => $reservation->id,
            'order_id'       => $orderId,
            'amount'         => $amount,
            'status'         => 'creating',
        ]);

        try {
            $customerDetails = [
                'first_name' => $reservation->customer_name,
                'phone'      => $reservation->customer_phone,
            ];
            if (!empty($reservation->customer_email)) {
                $customerDetails['email'] = $reservation->customer_email;
            }

            $payload = [
                'transaction_details' => [
                    'order_id'     => $orderId,
                    'gross_amount' => $amount,
                ],
                'customer_details' => $customerDetails,
                'item_details'     => [[
                    'id'       => 'reservation-deposit',
                    'price'    => $amount,
                    'quantity' => 1,
                    'name'     => 'Reservation Deposit',
                ]],
                'callbacks' => [
                    'finish' => route('reservation.history', ['order_id' => $orderId]),
                ],
            ];

            $response = $this->apiRequest('POST', '/snap/v1/transactions', $payload);
            $redirectUrl = $response['redirect_url'] ?? null;

            if (empty($redirectUrl)) {
                throw new RuntimeException('Midtrans tidak mengembalikan URL pembayaran yang valid.');
            }

            $paymentRecord->update([
                'status'       => 'pending',
                'redirect_url' => $redirectUrl,
            ]);

            return $redirectUrl;

        } catch (Exception $e) {
            $paymentRecord->update(['status' => 'failed']);
            throw $e;
        }
    }
}