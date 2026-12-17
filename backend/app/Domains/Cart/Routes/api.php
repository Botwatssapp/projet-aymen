<?php

use App\Domains\Cart\Http\Controllers\CartController;
use App\Domains\Cart\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

// Panier accessible aux invités : l'authentification Sanctum est optionnelle.
Route::prefix('cart')->name('cart.')->group(function (): void {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::post('merge', [CartController::class, 'merge'])
        ->middleware('auth:sanctum')
        ->name('merge');
    Route::post('items', [CartController::class, 'addItem'])->name('items.store');
    Route::patch('items/{item}', [CartController::class, 'updateItem'])->name('items.update');
    Route::delete('items/{item}', [CartController::class, 'removeItem'])->name('items.destroy');
    Route::delete('/', [CartController::class, 'clear'])->name('clear');
    Route::post('coupon', [CartController::class, 'applyCoupon'])->name('coupon.store');
    Route::delete('coupon', [CartController::class, 'removeCoupon'])->name('coupon.destroy');
});

Route::prefix('wishlist')->name('wishlist.')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [WishlistController::class, 'index'])->name('index');
    Route::post('items', [WishlistController::class, 'store'])->name('items.store');
    Route::delete('items/{product}', [WishlistController::class, 'destroy'])->name('items.destroy');
});
