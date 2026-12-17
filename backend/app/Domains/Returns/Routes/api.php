<?php

use App\Domains\Returns\Http\Controllers\AdminReturnRequestController;
use App\Domains\Returns\Http\Controllers\CustomerReturnRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('account/return-requests', [CustomerReturnRequestController::class, 'index'])->name('returns.customer.index');
    Route::post('orders/{orderIdentifier}/return-requests', [CustomerReturnRequestController::class, 'store'])->name('returns.customer.store');
    Route::get('account/return-requests/{uuid}', [CustomerReturnRequestController::class, 'show'])->name('returns.customer.show');
    Route::post('account/return-requests/{uuid}/cancel', [CustomerReturnRequestController::class, 'cancel'])->name('returns.customer.cancel');
    Route::post('account/return-requests/{uuid}/appeal', [CustomerReturnRequestController::class, 'appeal'])->name('returns.customer.appeal');
});

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'admin.panel'])
    ->name('admin.')
    ->group(function (): void {
        Route::get('return-requests/stats', [AdminReturnRequestController::class, 'stats'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.stats');

        Route::get('return-requests', [AdminReturnRequestController::class, 'index'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.index');
        Route::get('return-requests/{uuid}', [AdminReturnRequestController::class, 'show'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.show');
        Route::post('return-requests/{uuid}/accept', [AdminReturnRequestController::class, 'accept'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.accept');
        Route::post('return-requests/{uuid}/reject', [AdminReturnRequestController::class, 'reject'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.reject');
        Route::post('return-requests/{uuid}/receive', [AdminReturnRequestController::class, 'receive'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.receive');
        Route::post('return-requests/{uuid}/inspect', [AdminReturnRequestController::class, 'inspect'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.inspect');
        Route::post('return-requests/{uuid}/restock', [AdminReturnRequestController::class, 'restock'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.restock');
        Route::post('return-appeals/{appealId}/approve', [AdminReturnRequestController::class, 'approveAppeal'])
            ->middleware('permission:orders.returns.manage')
            ->name('returns.appeals.approve');
    });