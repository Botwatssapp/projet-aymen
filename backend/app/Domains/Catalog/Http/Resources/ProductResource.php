<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue « liste » d'un produit : volontairement légère.
 *
 * @mixin \App\Domains\Catalog\Models\Product
 */
class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'price' => (float) $this->price,
            'compare_at_price' => $this->compare_at_price !== null ? (float) $this->compare_at_price : null,
            'discount_percent' => $this->discountPercent(),
            'currency' => $this->currency,
            'stock_status' => $this->stock_status,
            'is_featured' => $this->is_featured,
            'is_new' => $this->is_new,
            'rating_avg' => round((float) $this->rating_avg, 2),
            'reviews_count' => (int) $this->reviews_count,
            'brand' => $this->whenLoaded('brand', fn () => [
                'name' => $this->brand?->name,
                'slug' => $this->brand?->slug,
            ]),
            'image' => $this->whenLoaded('primaryImage', fn () => $this->primaryImage?->path),
            'categories' => $this->whenLoaded(
                'categories',
                fn () => $this->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->all()
            ),
            'default_variant' => $this->whenLoaded(
                'defaultVariant',
                fn () => $this->defaultVariant ? new ProductVariantResource($this->defaultVariant) : null
            ),
        ];
    }
}
