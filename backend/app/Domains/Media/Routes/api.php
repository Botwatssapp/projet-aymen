<?php

use App\Domains\Media\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

// Téléversement réservé au staff avec permission media.manage (admin inclus via hasPermission).
Route::prefix('media')->name('media.')
    ->middleware(['auth:sanctum', 'admin.panel', 'permission:media.manage'])
    ->group(function (): void {
        Route::post('/', [MediaController::class, 'store'])->name('store');
        Route::delete('{uuid}', [MediaController::class, 'destroy'])->name('destroy');
    });
