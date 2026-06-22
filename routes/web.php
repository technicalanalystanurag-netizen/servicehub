<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\Provider\Auth\ProviderSessionController;
use App\Http\Controllers\Provider\ProviderPortalController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
})->name('home');

Route::middleware('guest:provider')->prefix('provider')->name('provider.')->group(function () {
    Route::get('/login', [ProviderSessionController::class, 'create'])->name('login');
    Route::post('/login', [ProviderSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth:provider', 'provider.active'])->prefix('provider')->name('provider.')->group(function () {
    Route::post('/logout', [ProviderSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [ProviderPortalController::class, 'dashboard'])->name('dashboard');
    Route::patch('/availability', [ProviderPortalController::class, 'updateAvailability'])->name('availability.update');
    Route::get('/bookings', [ProviderPortalController::class, 'bookings'])->name('bookings.index');
    Route::get('/bookings/{booking}', [ProviderPortalController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/accept', [ProviderPortalController::class, 'accept'])->name('bookings.accept');
    Route::patch('/bookings/{booking}/reject', [ProviderPortalController::class, 'reject'])->name('bookings.reject');
    Route::patch('/bookings/{booking}/status', [ProviderPortalController::class, 'updateStatus'])->name('bookings.status.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfilePhotoController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile/photo', [ProfilePhotoController::class, 'update'])->name('profile.photo.update');
    Route::delete('/profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');

    Route::resource('services', ServiceController::class)->only(['index', 'show']);
    Route::resource('bookings', BookingController::class)->only(['index', 'create', 'store', 'show']);
    Route::patch('/bookings/{booking}/receipt', [BookingController::class, 'reuploadReceipt'])->name('bookings.receipt.update');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/providers/performance', [ProviderController::class, 'performance'])->name('providers.performance');
        Route::resource('providers', ProviderController::class);
        Route::resource('services', ServiceController::class)->except(['show']);
        Route::delete('/services/{service}/images/{image}', [ServiceController::class, 'destroyImage'])->name('services.images.destroy');
        Route::patch('/services/{service}/images/reorder', [ServiceController::class, 'reorderImages'])->name('services.images.reorder');
        Route::get('/bookings', [BookingController::class, 'adminIndex'])->name('bookings.index');
        Route::get('/bookings/{booking}', [BookingController::class, 'adminShow'])->name('bookings.show');
        Route::patch('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.update-status');
        Route::patch('/bookings/{booking}/payment', [BookingController::class, 'reviewPayment'])->name('bookings.review-payment');
        Route::patch('/bookings/{booking}/proof', [BookingController::class, 'reviewProof'])->name('bookings.review-proof');
        Route::delete('/bookings/{booking}', [BookingController::class, 'adminDestroy'])->name('bookings.destroy');
        Route::get('/users/{user}/bookings', [UserController::class, 'bookings'])->name('users.bookings');
        Route::resource('users', UserController::class);
    });
});

require __DIR__.'/auth.php';
