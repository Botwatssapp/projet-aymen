<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Catalog\Models\Brand
 */
class BrandResource extends JsonResource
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
            'logo' => $this->logo_path,
            'website' => $this->website,
            'country_of_origin' => $this->country_of_origin,
            'products_count' => $this->when($this->products_count !== null, fn () => (int) $this->products_count),
        ];
    }
}
