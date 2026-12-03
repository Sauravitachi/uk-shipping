<?php

declare(strict_types=1);

use App\Http\Controllers\ShippingLabelController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome')->name('home');

Volt::route('quotes', 'pages.quotes')->name('quotes');
Volt::route('track', 'pages.track-search')->name('track.index');
Volt::route('track/{shipment:order_ref}', 'pages.track-show')->name('track.show');

Route::middleware('auth')->group(function (): void {
    Volt::route('book', 'pages.book')->name('book');
    Route::get('labels/{shipment:order_ref}', ShippingLabelController::class)->name('labels.download');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
