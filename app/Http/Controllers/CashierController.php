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
        
        // HAPUS BARIS INI: $errors = []; 
        
        $notice = session('cashier_notice', '');
        session()->forget('cashier_notice');
        $bookings = collect();
        $bookingUpdatesSnapshot = [];

        if ($isAuthenticated) {
            // Bersihkan pesanan gantung lama
            Reservation::where('status', 'pending_payment')
                ->where('updated_at', '<', now()->subMinutes(15))
                ->update(['status' => 'expired', 'deposit_status' => 'failed']);

            // Ambil semua pesanan aktif
            $bookings = Reservation::whereNotNull('table_number')
                ->where(function ($query) {
                    $query->whereIn('status', ['pending_payment', 'confirmed'])
                          ->orWhere(function ($q) {
                              $q->where('status', 'draft')
                                ->where('updated_at', '>=', now()->subMinutes(15));
                          });
                })
                ->latest('created_at')
                ->latest('id')
                ->get();

            // Format data untuk pengecekan notifikasi real-time (Polling)
            $bookingUpdatesSnapshot = $bookings->map(function ($booking) {
                return [
                    'id' => (string) $booking->id,
                    'status' => (string) $booking->status,
                    'updated_at' => (string) $booking->updated_at,
                ];
            })->toArray();
        }

        // HAPUS 'errors' dari dalam compact
        return view('cashier', compact('isAuthenticated', 'notice', 'bookings', 'bookingUpdatesSnapshot'));
    }

    // Endpoint API untuk mengecek pembaruan data secara real-time (Polling JSON)
    public function checkUpdates()
    {
        if (!$this->isAuthenticated()) {
            return response()->json(['error' => 'Cashier authentication is required.'], 401);
        }

        Reservation::where('status', 'pending_payment')
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'expired', 'deposit_status' => 'failed']);

        $bookings = Reservation::select('id', 'status', 'updated_at')
            ->whereNotNull('table_number')
            ->where(function ($query) {
                $query->whereIn('status', ['pending_payment', 'confirmed'])
                      ->orWhere(function ($q) {
                          $q->where('status', 'draft')
                            ->where('updated_at', '>=', now()->subMinutes(15));
                      });
            })->get();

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
            return back()->withErrors(['password' => 'The password is incorrect.']);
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
                return back()->withErrors(['delete' => 'Please select at least one valid booking.']);
            }

            if ($password !== $this->getCashierPassword()) {
                return back()->withErrors(['delete' => 'The verification password is incorrect. No bookings were deleted.']);
            }

            $deletedCount = Reservation::whereIn('id', $reservationIds)
                ->whereNotNull('table_number')
                ->where(function ($query) {
                    $query->whereIn('status', ['pending_payment', 'confirmed'])
                          ->orWhere(function ($q) {
                              $q->where('status', 'draft')
                                ->where('updated_at', '>=', now()->subMinutes(15));
                          });
                })->delete();

            if ($deletedCount > 0) {
                $notice = $deletedCount === 1
                    ? 'The booking was deleted and its table is now available.'
                    : "{$deletedCount} bookings were deleted and their tables are now available.";
                session(['cashier_notice' => $notice]);
            } else {
                return back()->withErrors(['delete' => 'No active bookings could be deleted.']);
            }

            return redirect()->route('cashier.index');
        }

        return back()->withErrors(['action' => 'This action is not available.']);
    }
}