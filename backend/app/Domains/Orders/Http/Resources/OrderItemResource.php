<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Orders\Models\OrderItem
 */
class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'name' => $this->name,
            'sku' => $this->sku,
            'variant_label' => $this->variant_label,
            'unit_price' => (float) $this->unit_price,
            'quantity' => $this->quantity,
            'discount_total' => (float) $this->discount_total,
            'line_total' => (float) $this->line_total,
            'product_slug' => $this->whenLoaded('product', fn () => $this->product?->slug),
            'options' => $this->options,
        ];
    }
}
