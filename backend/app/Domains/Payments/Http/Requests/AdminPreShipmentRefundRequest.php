<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Requests;

use App\Domains\Payments\Enums\RefundChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminPreShipmentRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::enum(RefundChannel::class)],
            'external_reference' => ['sometimes', 'nullable', 'string', 'max:255'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
            'evidence_media_ids' => ['sometimes', 'array'],
            'evidence_media_ids.*' => ['uuid'],
            'gateway_payload' => ['sometimes', 'array'],
        ];
    }

    public function idempotencyKey(): ?string
    {
        $header = $this->header('Idempotency-Key');

        return is_string($header) && $header !== '' ? substr($header, 0, 64) : null;
    }
}