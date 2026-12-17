<?php

use App\Domains\Catalog\Http\Controllers\BrandController;
use App\Domains\Catalog\Http\Controllers\CategoryController;
use App\Domains\Catalog\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::name('catalog.')->group(function (): void {
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/featured', [ProductController::class, 'featured'])->name('products.featured');
    Route::get('products/filters', [ProductController::class, 'filters'])->name('products.filters');
    Route::get('products/{slug}/related', [ProductController::class, 'related'])->name('products.related');
    Route::get('products/{slug}', [ProductController::class, 'show'])->name('products.show');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');

    Route::get('brands', [BrandController::class, 'index'])->name('brands.index');
    Route::get('brands/{slug}', [BrandController::class, 'show'])->name('brands.show');
});
