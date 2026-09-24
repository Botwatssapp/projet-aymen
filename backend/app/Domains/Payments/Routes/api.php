<?php

use App\Domains\Payments\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('payments')->name('payments.')->group(function (): void {
    Route::get('methods', [PaymentController::class, 'methods'])->name('methods');

    // Webhooks PSP : authentifiés par signature, pas par token utilisateur.
    Route::match(['get', 'post'], 'webhook/{gateway}', [PaymentController::class, 'webhook'])
        ->middleware('throttle:webhooks')
        ->name('webhook');
});

Route::post('orders/{uuid}/pay', [PaymentController::class, 'initiate'])
    ->middleware(['auth:sanctum', 'throttle:checkout'])
    ->name('payments.initiate');
