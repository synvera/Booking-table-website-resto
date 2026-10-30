<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\CashierController;

Route::get('/', [ReservationController::class, 'index'])->name('home');

// Stage 1
Route::get('/stage-1', [ReservationController::class, 'stageOne'])->name('reservation.stage1');
Route::post('/stage-1', [ReservationController::class, 'storeStageOne'])->name('reservation.stage1.store');

// Dummy routes (untuk link navigasi & riwayat)
Route::get('/stage-2', fn() => 'Halaman Stage 2 (Pilih Meja)')->name('reservation.stage2');
Route::get('/history', fn() => 'Halaman Riwayat Reservasi')->name('reservation.history');

Route::get('/stage-2', [ReservationController::class, 'stageTwo'])->name('reservation.stage2');
Route::post('/stage-2', [ReservationController::class, 'storeStageTwo'])->name('reservation.stage2.store');

// Dummy Route untuk Stage 3 selanjutnya
Route::get('/stage-3', fn() => 'Halaman Stage 3 (Detail Pemesan)')->name('reservation.stage3');

Route::get('/stage-3', [ReservationController::class, 'stageThree'])->name('reservation.stage3');
Route::post('/stage-3', [ReservationController::class, 'storeStageThree'])->name('reservation.stage3.store');

// Dummy Route untuk Stage 4 selanjutnya
Route::get('/stage-4', fn() => 'Halaman Stage 4 (Special Requests)')->name('reservation.stage4');

Route::get('/stage-4', [ReservationController::class, 'stageFour'])->name('reservation.stage4');
Route::post('/stage-4', [ReservationController::class, 'storeStageFour'])->name('reservation.stage4.store');

// Dummy Route untuk Stage 5 selanjutnya (Review & Bayar DP Midtrans)
Route::get('/stage-5', [ReservationController::class, 'stageFive'])->name('reservation.stage5');
Route::post('/stage-5', [ReservationController::class, 'storeStageFive'])->name('reservation.stage5.store');

Route::get('/history', [ReservationController::class, 'history'])->name('reservation.history');

Route::get('/cashier', [CashierController::class, 'index'])->name('cashier.index');
Route::post('/cashier', [CashierController::class, 'action'])->name('cashier.action');
Route::get('/cashier/updates', [CashierController::class, 'checkUpdates'])->name('cashier.updates');