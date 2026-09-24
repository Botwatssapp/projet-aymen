<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Catalog\Models\ProductImage
 */
class ProductImageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'path' => $this->path,
            'alt' => $this->alt,
            'position' => $this->position,
            'is_primary' => $this->is_primary,
        ];
    }
}
