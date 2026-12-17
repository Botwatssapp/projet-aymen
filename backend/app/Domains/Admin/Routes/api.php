<?php

use App\Domains\Admin\Http\Controllers\AdminAccessController;
use App\Domains\Admin\Http\Controllers\AdminDashboardController;
use App\Domains\Orders\Http\Controllers\AdminOrderController;
use App\Domains\Payments\Http\Controllers\AdminPaymentReconciliationController;
use App\Domains\Payments\Http\Controllers\AdminRefundController;
use Illuminate\Support\Facades\Route;

/*
| Routes back-office : auth Sanctum + accès staff (admin ou gestionnaire avec permissions).
*/
Route::prefix('admin')
    ->middleware(['auth:sanctum', 'admin.panel'])
    ->name('admin.')
    ->group(function (): void {
        Route::get('ping', [AdminAccessController::class, 'ping'])->name('ping');
        Route::get('me', [AdminAccessController::class, 'me'])->name('me');
        Route::get('dashboard', [AdminDashboardController::class, 'index'])
            ->middleware('permission:analytics.view')
            ->name('dashboard');

        Route::prefix('orders')->name('orders.')->group(function (): void {
            Route::get('/', [AdminOrderController::class, 'index'])
                ->middleware('permission:orders.view')
                ->name('index');
            Route::get('{uuid}', [AdminOrderController::class, 'show'])
                ->middleware('permission:orders.view')
                ->name('show');
            Route::patch('{uuid}/status', [AdminOrderController::class, 'updateStatus'])
                ->middleware('permission:orders.manage')
                ->name('status');
            Route::patch('{uuid}/shipping', [AdminOrderController::class, 'updateShipping'])
                ->middleware('permission:orders.manage_shipping')
                ->name('shipping');

            Route::get('{uuid}/refunds', [AdminRefundController::class, 'index'])
                ->middleware('permission:orders.refund')
                ->name('refunds.index');

            Route::get('{uuid}/financial-context', [AdminRefundController::class, 'financialContext'])
                ->middleware('permission:orders.refund')
                ->name('financial-context');

            Route::get('{uuid}/refund-eligibility', [AdminRefundController::class, 'refundEligibility'])
                ->middleware('permission:orders.refund')
                ->name('refund-eligibility');

            Route::post('{uuid}/refunds', [AdminRefundController::class, 'store'])
                ->middleware('permission:orders.refund')
                ->name('refunds.store');

            Route::post('{uuid}/pre-shipment-refund', [AdminRefundController::class, 'preShipment'])
                ->middleware('permission:orders.refund')
                ->name('refunds.pre-shipment');

            Route::post('{uuid}/reconciliation/propose', [AdminPaymentReconciliationController::class, 'propose'])
                ->middleware('permission:orders.refund')
                ->name('reconciliation.propose');

            Route::post('{uuid}/reconciliation/approve', [AdminPaymentReconciliationController::class, 'approve'])
                ->middleware('permission:orders.refund')
                ->name('reconciliation.approve');
        });
    });