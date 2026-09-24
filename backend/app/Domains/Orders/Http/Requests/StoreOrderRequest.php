<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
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
        $address = [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:16'],
            'country_code' => ['required', 'string', 'size:2'],
        ];

        $rules = [
            'customer_email' => ['required', 'email:rfc', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:32'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'shipping_method' => ['nullable', 'string', 'max:32'],
            'payment_method' => ['nullable', 'string', 'max:32'],
            'shipping_address' => ['required', 'array'],
            'billing_address' => ['nullable', 'array'],
        ];

        foreach ($address as $field => $fieldRules) {
            $rules['shipping_address.'.$field] = $fieldRules;
            $rules['billing_address.'.$field] = array_map(
                fn (string $rule) => $rule === 'required' ? 'sometimes' : $rule,
                $fieldRules,
            );
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'shipping_address.first_name' => 'prénom de livraison',
            'shipping_address.last_name' => 'nom de livraison',
            'shipping_address.line1' => 'adresse de livraison',
            'shipping_address.city' => 'ville de livraison',
            'shipping_address.country_code' => 'pays de livraison',
        ];
    }
}
