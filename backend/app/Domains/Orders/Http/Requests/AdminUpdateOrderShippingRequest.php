<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUpdateOrderShippingRequest extends FormRequest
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
            'carrier' => ['sometimes', 'nullable', 'string', 'max:64'],
            'tracking_number' => ['sometimes', 'nullable', 'string', 'max:128'],
            'tracking_url' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'shipment_status' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in([
                    'pending', 'ready', 'in_transit', 'out_for_delivery', 'delivered', 'returned', 'failed',
                ]),
            ],
        ];
    }
}