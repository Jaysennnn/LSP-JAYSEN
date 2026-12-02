<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->name('login.store');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:user'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/pemesanan', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/pemesanan/{booking}/menunggu', [BookingController::class, 'waiting'])->name('bookings.waiting');
    Route::get('/pemesanan/{booking}/status', [BookingController::class, 'status'])->name('bookings.status');
    Route::post('/pemesanan/{booking}/pembayaran', [BookingController::class, 'submitPayment'])->name('payments.store');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::patch('/pendaftaran/{user}', [AdminController::class, 'updateAccount'])->name('accounts.update');
    Route::patch('/pemesanan/{booking}', [AdminController::class, 'updateBooking'])->name('bookings.update');
    Route::patch('/pembayaran/{payment}', [AdminController::class, 'updatePayment'])->name('payments.update');
    Route::get('/pembayaran/{payment}/bukti', [AdminController::class, 'downloadPaymentEvidence'])->name('payments.evidence');
    Route::post('/pengumuman', [AdminController::class, 'storeAnnouncement'])->name('announcements.store');
    Route::put('/pengumuman/{announcement}', [AdminController::class, 'updateAnnouncement'])->name('announcements.update');
    Route::delete('/pengumuman/{announcement}', [AdminController::class, 'destroyAnnouncement'])->name('announcements.destroy');
});
