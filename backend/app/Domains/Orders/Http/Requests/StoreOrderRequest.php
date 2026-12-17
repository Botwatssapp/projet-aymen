<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shipping_address_uuid' => ['required', 'string', 'uuid'],
            'billing_address_uuid' => ['nullable', 'string', 'uuid'],
            'shipping_method' => ['nullable', 'string', 'max:32'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'customer_email' => ['prohibited'],
            'customer_phone' => ['prohibited'],
            'subtotal' => ['prohibited'],
            'discount_total' => ['prohibited'],
            'tax_total' => ['prohibited'],
            'shipping_total' => ['prohibited'],
            'grand_total' => ['prohibited'],
            'payment_status' => ['prohibited'],
            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
            'shipping_address' => ['prohibited'],
            'billing_address' => ['prohibited'],
            'payment_method' => ['prohibited'],
            'card_number' => ['prohibited'],
            'cvv' => ['prohibited'],
            'card_expiry' => ['prohibited'],
            'cardholder_name' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'shipping_address_uuid' => 'adresse de livraison',
            'billing_address_uuid' => 'adresse de facturation',
        ];
    }
}