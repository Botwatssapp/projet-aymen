<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vue « fiche produit » : contenu complet + traduction de la locale demandée.
 *
 * @mixin \App\Domains\Catalog\Models\Product
 */
class ProductDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = $request->query('locale', app()->getLocale());
        $translation = $this->relationLoaded('translations') && is_string($locale)
            ? $this->translate($locale)
            : null;

        return [
            'id' => $this->uuid,
            'name' => $translation?->name ?? $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'short_description' => $translation?->short_description ?? $this->short_description,
            'description' => $translation?->description ?? $this->description,
            'ingredients' => $translation?->ingredients ?? $this->ingredients,
            'usage_instructions' => $translation?->usage_instructions ?? $this->usage_instructions,
            'benefits' => $translation?->benefits ?? $this->benefits,
            'origin' => $this->origin,
            'certifications' => $this->certifications ?? [],
            'price' => (float) $this->price,
            'compare_at_price' => $this->compare_at_price !== null ? (float) $this->compare_at_price : null,
            'discount_percent' => $this->discountPercent(),
            'currency' => $this->currency,
            'stock_status' => $this->stock_status,
            'weight' => $this->weight !== null ? (float) $this->weight : null,
            'dimensions' => $this->dimensions,
            'rating_avg' => round((float) $this->rating_avg, 2),
            'reviews_count' => (int) $this->reviews_count,
            'is_featured' => $this->is_featured,
            'is_new' => $this->is_new,
            'published_at' => $this->published_at?->toIso8601String(),
            'seo' => [
                'title' => $translation?->seo_title ?? $this->seo_title ?? $this->name,
                'description' => $translation?->seo_description ?? $this->seo_description,
            ],
            'brand' => $this->whenLoaded('brand', fn () => $this->brand ? new BrandResource($this->brand) : null),
            'categories' => $this->whenLoaded(
                'categories',
                fn () => $this->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->all()
            ),
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'variants' => ProductVariantResource::collection($this->whenLoaded('variants')),
            'attributes' => $this->whenLoaded(
                'attributeValues',
                fn () => $this->attributeValues->map(fn ($pa) => [
                    'name' => $pa->attribute?->name,
                    'slug' => $pa->attribute?->slug,
                    'value' => $pa->displayValue(),
                ])->all()
            ),
            'available_locales' => $this->whenLoaded(
                'translations',
                fn () => $this->translations->pluck('locale')->all()
            ),
        ];
    }
}
