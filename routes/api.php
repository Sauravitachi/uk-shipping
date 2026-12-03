<?php

declare(strict_types=1);

use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/quotes', QuoteController::class)
    ->middleware('throttle:quotes')
    ->name('api.quotes');
