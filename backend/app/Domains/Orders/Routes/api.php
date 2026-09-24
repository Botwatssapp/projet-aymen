<?php

use App\Domains\Orders\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('orders')->name('orders.')->middleware(['auth:sanctum', 'throttle:checkout'])->group(function (): void {
    Route::post('/', [OrderController::class, 'store'])->name('store');
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('{uuid}', [OrderController::class, 'show'])->name('show');
    Route::post('{uuid}/cancel', [OrderController::class, 'cancel'])->name('cancel');
});
