<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

// Customer side
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/book', [BookingController::class, 'create'])->name('booking.create');
Route::post('/book', [BookingController::class, 'store'])->middleware('throttle:20,1')->name('booking.store');
Route::get('/availability', [BookingController::class, 'availability'])->middleware('throttle:60,1')->name('booking.availability');

Route::get('/my-booking', [BookingController::class, 'lookupForm'])->name('booking.lookup');
Route::post('/my-booking', [BookingController::class, 'lookup'])->middleware('throttle:10,1')->name('booking.lookup.submit');
Route::get('/booking/{booking}', [BookingController::class, 'show'])->name('booking.show');
Route::post('/booking/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');

Route::get('/booking/{booking}/pay', [PaymentController::class, 'show'])->name('payment.show');
Route::post('/booking/{booking}/pay', [PaymentController::class, 'process'])->middleware('throttle:10,1')->name('payment.process');

// Admin side
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [Admin\AuthController::class, 'showLogin'])->name('login');
        // Per-IP cap on top of the per-email lockout in AuthController (stops spraying many emails).
        Route::post('/login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.submit');
    });

    Route::middleware(['auth', 'admin', 'demo.readonly'])->group(function () {
        Route::post('/logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
        Route::patch('/bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
        Route::resource('packages', Admin\PackageController::class)->except('show');
    });
});
