<?php

use App\Domains\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('products/{slug}/reviews')->name('reviews.')->group(function (): void {
    Route::get('/', [ReviewController::class, 'index'])->name('index');
    Route::get('summary', [ReviewController::class, 'summary'])->name('summary');
    Route::post('/', [ReviewController::class, 'store'])->middleware('auth:sanctum')->name('store');
});
