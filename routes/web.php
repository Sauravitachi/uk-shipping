<?php

declare(strict_types=1);

use App\Http\Controllers\LabelDownloadController;
use App\Http\Controllers\ShippingLabelController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome')->name('home');

Volt::route('quotes', 'pages.quotes')->name('quotes');
Volt::route('track', 'pages.track-search')->name('track.index');
Route::get('track/{shipment:order_ref}', [TrackingController::class, 'show'])->name('track.show');

Route::middleware('auth')->group(function (): void {
    Volt::route('book', 'pages.book')->name('book');
    Route::get('labels/{shipment:order_ref}', ShippingLabelController::class)->name('labels.download');
    Route::get('shipments/{shipment:order_ref}/label', LabelDownloadController::class)
        ->middleware('can:view,shipment')
        ->name('shipments.label');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
