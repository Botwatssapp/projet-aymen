<?php

declare(strict_types=1);

namespace App\Domains\Cart\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Cart\Models\CartItem
 */
class CartItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'product' => [
                'id' => $this->product?->uuid,
                'name' => $this->name,
                'slug' => $this->product?->slug,
            ],
            'variant' => $this->variant === null ? null : [
                'id' => $this->variant->uuid,
                'label' => $this->variant_label ?? $this->variant->label(),
                'sku' => $this->variant->sku,
            ],
            'sku' => $this->sku,
            'unit_price' => (float) $this->unit_price,
            'quantity' => $this->quantity,
            'discount_total' => (float) $this->discount_total,
            'line_total' => (float) $this->line_total,
            'options' => $this->options,
        ];
    }
}
