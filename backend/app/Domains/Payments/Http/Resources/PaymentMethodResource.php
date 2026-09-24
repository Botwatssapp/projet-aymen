<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Payments\Models\PaymentMethod
 */
class PaymentMethodResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'gateway' => $this->gateway,
            'description' => $this->description,
            'logo' => $this->logo_path,
            'requires_redirect' => $this->requires_redirect,
            'is_default' => $this->is_default,
            'fees' => [
                'fixed' => (float) $this->fee_fixed,
                'percent' => (float) $this->fee_percent,
            ],
        ];
    }
}
