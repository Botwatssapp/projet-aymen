<?php

use App\Domains\Notifications\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('notifications')->name('notifications.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::post('read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::post('{id}/read', [NotificationController::class, 'markAsRead'])->name('read');
});
