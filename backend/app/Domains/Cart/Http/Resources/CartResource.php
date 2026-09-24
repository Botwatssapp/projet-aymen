<?php

declare(strict_types=1);

namespace App\Domains\Cart\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Cart\Models\Cart
 */
class CartResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            // Le jeton n'est renvoyé qu'aux paniers invités, pour le stocker côté front.
            'token' => $this->when($this->user_id === null, fn () => $this->session_token),
            'status' => $this->status,
            'currency' => $this->currency,
            'coupon_code' => $this->coupon_code,
            'items_count' => $this->itemsCount(),
            'items' => CartItemResource::collection($this->whenLoaded('items')),
            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'discount_total' => (float) $this->discount_total,
                'tax_total' => (float) $this->tax_total,
                'shipping_total' => (float) $this->shipping_total,
                'grand_total' => (float) $this->grand_total,
            ],
            'expires_at' => $this->expires_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
