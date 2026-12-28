<?php

use App\Modules\Payments\Http\Controllers\StripeController;
use Illuminate\Support\Facades\Route;

/*
 |--------------------------------------------------------------------------
 | Payments Module Routes
 |--------------------------------------------------------------------------
 |
 | Registered by PaymentsModuleServiceProvider::boot(). Stripe payment
 | status/cancel and the webhook endpoint. The webhook is public and rate
 | limited only by Stripe delivery; success/status/cancel are public by
 | design (order number acts as the tracking token) and validated inside
 | the controller.
 |
 */

Route::middleware('web')->group(function () {
    Route::get('/stripe/payment/{orderNumber}', [StripeController::class, 'success'])->name('stripe.payment');
    Route::get('/stripe/status/{orderNumber}', [StripeController::class, 'status'])->name('stripe.status');
    Route::post('/stripe/cancel/{orderNumber}', [StripeController::class, 'cancel'])->name('stripe.cancel');
    Route::post('/stripe/webhook', [StripeController::class, 'webhook'])->middleware('throttle:60,1')->name('stripe.webhook');
});
