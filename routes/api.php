<?php

declare(strict_types=1);

use App\Http\Controllers\Api\QuoteController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/quotes', QuoteController::class)
    ->middleware('throttle:quotes')
    ->name('api.quotes');

Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('auth')
    ->name('api.checkout');

Route::post('/webhooks/stripe', [WebhookController::class, 'stripe'])
    ->name('api.webhooks.stripe');

Route::post('/webhooks/carrier', [WebhookController::class, 'carrier'])
    ->name('api.webhooks.carrier');
