<?php

declare(strict_types=1);

namespace App\Domains\Cart\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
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
            // `product` accepte un slug ou un UUID, `variant` un UUID ou un SKU.
            'product' => ['required', 'string', 'max:255'],
            'variant' => ['nullable', 'string', 'max:64'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ];
    }
}
