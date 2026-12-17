<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductImage;
use App\Domains\Media\Models\Media;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminProductImageController
{
    public function store(Request $request, string $productUuid): JsonResponse
    {
        $product = Product::query()->where('uuid', $productUuid)->firstOrFail();

        $data = $request->validate([
            'media_id' => ['required', 'uuid', 'exists:media,uuid'],
            'alt' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        $media = Media::query()->where('uuid', $data['media_id'])->firstOrFail();

        if ($media->mime_type !== null && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return ApiResponse::error('Seules les images sont acceptées pour un produit.', 422);
        }

        if (! empty($data['is_primary'])) {
            ProductImage::query()->where('product_id', $product->getKey())->update(['is_primary' => false]);
        }

        $image = ProductImage::create([
            'product_id' => $product->getKey(),
            'disk' => $media->disk,
            'path' => $media->path,
            'alt' => $data['alt'] ?? $media->alt,
            'position' => $data['position'] ?? 0,
            'is_primary' => (bool) ($data['is_primary'] ?? false),
        ]);

        return ApiResponse::created([
            'id' => $image->getKey(),
            'url' => $image->url(),
            'is_primary' => $image->is_primary,
            'alt' => $image->alt,
        ]);
    }

    public function destroy(int $imageId): JsonResponse
    {
        $image = ProductImage::query()->findOrFail($imageId);
        $image->delete();

        return ApiResponse::message('Image retirée du produit.');
    }
}