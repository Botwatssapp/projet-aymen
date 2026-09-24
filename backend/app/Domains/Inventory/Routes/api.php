<?php

use App\Domains\Catalog\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

/**
 * Disponibilité publique d'un produit : utilisée par la fiche produit pour
 * rafraîchir le stock sans recharger tout le catalogue.
 */
Route::get('inventory/{slug}', function (string $slug) {
    $product = Product::query()
        ->published()
        ->with(['variants.inventory'])
        ->where('slug', $slug)
        ->firstOrFail();

    return ApiResponse::success([
        'product' => $product->slug,
        'stock_status' => $product->stock_status,
        'variants' => $product->variants->map(fn ($variant) => [
            'id' => $variant->uuid,
            'sku' => $variant->sku,
            'label' => $variant->label(),
            'available_quantity' => $variant->inventory?->available() ?? $variant->stock,
            'low_stock' => (bool) $variant->inventory?->isLowStock(),
        ])->all(),
    ]);
})->name('inventory.show');
