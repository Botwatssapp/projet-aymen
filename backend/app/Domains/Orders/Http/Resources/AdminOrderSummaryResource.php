<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Orders\Models\Order
 */
class AdminOrderSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $shipping = $this->addresses->firstWhere('type', 'shipping');
        if ($shipping === null && $this->relationLoaded('addresses')) {
            $shipping = $this->addresses->first();
        }
        $firstItem = $this->relationLoaded('items') ? $this->items->first() : null;

        $customerName = $shipping
            ? trim(($shipping->first_name ?? '').' '.($shipping->last_name ?? ''))
            : '';

        return [
            'id' => $this->uuid,
            'order_number' => $this->order_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->paymentStatus()->value,
            'payment_status_label' => $this->paymentStatus()->label(),
            'currency' => $this->currency,
            'grand_total' => (float) $this->grand_total,
            'placed_at' => $this->placed_at?->toIso8601String(),
            'customer_name' => $customerName !== '' ? $customerName : null,
            'customer_email' => $this->customer_email,
            'line_preview' => $firstItem?->name,
            'items_count' => $this->whenLoaded('items', fn () => (int) $this->items->sum('quantity')),
        ];
    }
}