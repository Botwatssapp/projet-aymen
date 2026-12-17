<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Catalog\Models\ProductVariant
 */
class ProductVariantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $available = $this->relationLoaded('inventory') && $this->inventory !== null
            ? $this->inventory->available()
            : $this->stock;

        return [
            'id' => $this->uuid,
            'label' => $this->label(),
            'sku' => $this->sku,
            'size' => $this->size,
            'volume' => $this->volume,
            'price' => (float) $this->price,
            'compare_at_price' => $this->compare_at_price !== null ? (float) $this->compare_at_price : null,
            'weight' => $this->weight !== null ? (float) $this->weight : null,
            'is_default' => $this->is_default,
            'available_quantity' => (int) $available,
            'in_stock' => (int) $available > 0,
            'is_active' => $this->is_active,
            'inventory' => $this->whenLoaded('inventory', fn () => $this->inventory ? [
                'quantity' => (int) $this->inventory->quantity,
                'reserved' => (int) $this->inventory->reserved,
                'available' => $this->inventory->available(),
            ] : null),
        ];
    }
}
