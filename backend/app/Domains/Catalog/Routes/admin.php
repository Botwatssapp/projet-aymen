<?php

use App\Domains\Catalog\Http\Controllers\AdminCategoryController;
use App\Domains\Catalog\Http\Controllers\AdminInventoryController;
use App\Domains\Catalog\Http\Controllers\AdminProductController;
use App\Domains\Catalog\Http\Controllers\AdminProductImageController;
use App\Domains\Catalog\Http\Controllers\AdminProductVariantController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->middleware(['auth:sanctum', 'admin.panel'])
    ->name('admin.')
    ->group(function (): void {
        Route::get('categories', [AdminCategoryController::class, 'index'])
            ->middleware('permission:catalog.view')
            ->name('categories.index');

        Route::get('products', [AdminProductController::class, 'index'])
            ->middleware('permission:catalog.view')
            ->name('products.index');

        Route::post('products', [AdminProductController::class, 'store'])
            ->middleware('permission:catalog.manage')
            ->name('products.store');

        Route::get('products/{uuid}', [AdminProductController::class, 'show'])
            ->middleware('permission:catalog.view')
            ->name('products.show');

        Route::patch('products/{uuid}', [AdminProductController::class, 'update'])
            ->middleware('permission:catalog.manage')
            ->name('products.update');

        Route::post('products/{uuid}/variants', [AdminProductVariantController::class, 'store'])
            ->middleware('permission:catalog.manage')
            ->name('products.variants.store');

        Route::patch('product-variants/{variantUuid}', [AdminProductVariantController::class, 'update'])
            ->middleware('permission:catalog.manage')
            ->name('products.variants.update');

        Route::post('products/{uuid}/images', [AdminProductImageController::class, 'store'])
            ->middleware('permission:catalog.manage')
            ->name('products.images.store');

        Route::delete('product-images/{imageId}', [AdminProductImageController::class, 'destroy'])
            ->middleware('permission:catalog.manage')
            ->name('products.images.destroy');

        Route::get('inventory', [AdminInventoryController::class, 'index'])
            ->middleware('permission:inventory.view')
            ->name('inventory.index');

        Route::get('product-variants/{variantUuid}/inventory/movements', [AdminInventoryController::class, 'movements'])
            ->middleware('permission:inventory.view')
            ->name('inventory.movements');

        Route::post('product-variants/{variantUuid}/inventory/adjust', [AdminInventoryController::class, 'adjust'])
            ->middleware('permission:inventory.manage')
            ->name('inventory.adjust');
    });