<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\CalculateBreakdownController;
use App\Http\Controllers\Api\V1\CalculateFeeController;
use App\Http\Controllers\Api\V1\MidtransWebhookController;
use App\Http\Controllers\Api\V1\OrderStatusController;
use App\Http\Controllers\Api\V1\ReverseGeocodeController;
use App\Http\Controllers\Api\V1\TechnicianNearbyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Publik: simulasi ongkir Landing Page (K3)
    Route::get('/calculate-fee', CalculateFeeController::class)->middleware('throttle:60,1')->name('calculate-fee');

    // Reverse geocoding Nominatim via server (R10), dipakai peta registrasi mitra & booking
    Route::get('/geocode/reverse', ReverseGeocodeController::class)->middleware('throttle:20,1')->name('geocode.reverse');

    // Webhook Midtrans: tanpa CSRF/auth, diamankan signature SHA-512 (R5)
    Route::post('/webhooks/midtrans', MidtransWebhookController::class)->name('webhooks.midtrans');

    // Sanctum stateful (cookie session + CSRF) dipanggil dari Blade (R9)
    Route::middleware(['auth:sanctum', 'role:customer'])->group(function () {
        Route::get('/technicians/nearby', TechnicianNearbyController::class)->middleware('throttle:60,1')->name('technicians.nearby');
    });
    Route::middleware(['auth:sanctum', 'role:teknisi'])->get('/calculate-breakdown', CalculateBreakdownController::class)->name('calculate-breakdown');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/orders/{order}/status', OrderStatusController::class)->name('orders.status');
    });
});
