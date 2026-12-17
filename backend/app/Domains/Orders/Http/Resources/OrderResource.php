<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Orders\Models\Order
 */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'order_number' => $this->order_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_status' => $this->paymentStatus()->value,
            'payment_status_label' => $this->paymentStatus()->label(),
            'is_cancellable' => $this->isCancellable(),
            'currency' => $this->currency,
            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'discount_total' => (float) $this->discount_total,
                'tax_total' => (float) $this->tax_total,
                'shipping_total' => (float) $this->shipping_total,
                'grand_total' => (float) $this->grand_total,
                'paid_total' => (float) $this->paid_total,
                'refunded_total' => (float) $this->refunded_total,
                'outstanding' => $this->outstandingAmount(),
            ],
            'coupon_code' => $this->coupon_code,
            'customer' => [
                'email' => $this->customer_email,
                'phone' => $this->customer_phone,
                'note' => $this->customer_note,
            ],
            'items_count' => $this->whenLoaded('items', fn () => (int) $this->items->sum('quantity')),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'addresses' => $this->whenLoaded('addresses', fn () => $this->addresses->mapWithKeys(fn ($a) => [
                $a->type => [
                    'first_name' => $a->first_name,
                    'last_name' => $a->last_name,
                    'company' => $a->company,
                    'phone' => $a->phone,
                    'line1' => $a->line1,
                    'line2' => $a->line2,
                    'city' => $a->city,
                    'region' => $a->region,
                    'postal_code' => $a->postal_code,
                    'country_code' => $a->country_code,
                ],
            ])->all()),
            'history' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->map(fn ($h) => [
                'from' => $h->from_status,
                'to' => $h->to_status,
                'comment' => $h->comment,
                'at' => $h->created_at?->toIso8601String(),
            ])->all()),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($p) => [
                'id' => $p->uuid,
                'gateway' => $p->gateway,
                'status' => $p->status,
                'amount' => (float) $p->amount,
                'card_brand' => $p->card_brand,
                'card_last4' => $p->card_last4,
            ])->all()),
            'shipments' => $this->whenLoaded('shipments', fn () => $this->shipments->map(fn ($s) => [
                'id' => $s->uuid,
                'carrier' => $s->carrier,
                'status' => $s->status,
                'tracking_number' => $s->tracking_number,
                'tracking_url' => $s->tracking_url,
                'shipped_at' => $s->shipped_at?->toIso8601String(),
                'estimated_delivery_at' => $s->estimated_delivery_at?->toIso8601String(),
            ])->all()),
            'placed_at' => $this->placed_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
