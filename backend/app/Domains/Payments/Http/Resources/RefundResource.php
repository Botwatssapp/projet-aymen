<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Resources;

use App\Domains\Payments\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Refund */
class RefundResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'status' => $this->status,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'channel' => $this->channel?->value ?? $this->channel,
            'refund_context' => $this->refund_context?->value ?? $this->refund_context,
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'failure_code' => $this->failure_code,
            'failure_message' => $this->failure_message,
        ];
    }
}