<?php

declare(strict_types=1);

namespace App\Domains\Returns\Http\Resources;

use App\Domains\Returns\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ReturnRequest */
class ReturnRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'order_id' => $this->order?->uuid,
            'order_number' => $this->order?->order_number,
            'status' => $this->status->value,
            'reason' => $this->reason,
            'delivery_deadline_at' => $this->delivery_deadline_at?->toIso8601String(),
            'shipping_method' => $this->shipping_method,
            'rejection_reason' => $this->rejection_reason,
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'rejected_at' => $this->rejected_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'order_item_id' => $item->order_item_id,
                'quantity' => $item->quantity,
                'name' => $item->relationLoaded('orderItem') ? $item->orderItem?->name : null,
                'sku' => $item->relationLoaded('orderItem') ? $item->orderItem?->sku : null,
            ])),
            'inspection' => $this->whenLoaded('inspection', fn () => $this->inspection ? [
                'condition' => $this->inspection->condition->value,
                'notes' => $request->user()?->canAccessBackoffice()
                    ? $this->inspection->notes
                    : null,
                'inspected_at' => $this->inspection->inspected_at?->toIso8601String(),
            ] : null),
            'customer' => $this->when(
                $this->relationLoaded('user') && $request->user()?->canAccessBackoffice(),
                fn () => [
                    'email' => $this->user?->email,
                    'name' => trim(($this->user?->first_name ?? '').' '.($this->user?->last_name ?? '')),
                ],
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}