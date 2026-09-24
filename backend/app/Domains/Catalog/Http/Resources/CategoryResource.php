<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Catalog\Models\Category
 */
class CategoryResource extends JsonResource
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
            'description' => $this->description,
            'image' => $this->image_path,
            'icon' => $this->icon,
            'is_featured' => $this->is_featured,
            'products_count' => $this->when($this->products_count !== null, fn () => (int) $this->products_count),
            'seo' => [
                'title' => $this->seo_title ?? $this->name,
                'description' => $this->seo_description,
            ],
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? [
                'name' => $this->parent->name,
                'slug' => $this->parent->slug,
            ] : null),
            'children' => self::collection($this->whenLoaded('children')),
        ];
    }
}
