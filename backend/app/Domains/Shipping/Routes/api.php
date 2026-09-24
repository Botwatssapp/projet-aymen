<?php

use App\Domains\Shipping\Http\Controllers\ShippingController;
use Illuminate\Support\Facades\Route;

Route::prefix('shipping')->name('shipping.')->group(function (): void {
    Route::get('methods', [ShippingController::class, 'methods'])->name('methods');
    Route::get('quote', [ShippingController::class, 'quote'])->name('quote');
});
