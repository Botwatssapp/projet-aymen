<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Resources\ProductVariantResource;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariant;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminProductVariantController
{
    public function store(Request $request, string $productUuid): JsonResponse
    {
        $product = Product::query()->where('uuid', $productUuid)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['required', 'string', 'max:64'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['is_default'])) {
            ProductVariant::query()->where('product_id', $product->getKey())->update(['is_default' => false]);
        }

        $variant = ProductVariant::create([
            'product_id' => $product->getKey(),
            'name' => $data['name'],
            'sku' => $data['sku'],
            'price' => $data['price'] ?? $product->price,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'is_default' => (bool) ($data['is_default'] ?? false),
            'stock' => 0,
        ]);

        $variant->inventory()->create([
            'quantity' => 0,
            'reserved' => 0,
            'low_stock_threshold' => 5,
        ]);

        return ApiResponse::created(new ProductVariantResource($variant->fresh(['inventory'])));
    }

    public function update(Request $request, string $variantUuid): JsonResponse
    {
        $variant = ProductVariant::query()->where('uuid', $variantUuid)->firstOrFail();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'sku' => ['sometimes', 'string', 'max:64'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['is_default'])) {
            ProductVariant::query()
                ->where('product_id', $variant->product_id)
                ->whereKeyNot($variant->getKey())
                ->update(['is_default' => false]);
        }

        $variant->fill($data)->save();

        return ApiResponse::success(new ProductVariantResource($variant->fresh(['inventory'])));
    }
}