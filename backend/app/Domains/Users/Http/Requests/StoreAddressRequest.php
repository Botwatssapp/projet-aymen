<?php

declare(strict_types=1);

namespace App\Domains\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->user() === null) {
            return false;
        }

        $uuid = $this->route()?->parameter('uuid') ?? $this->route()?->parameter('address');

        if (is_string($uuid) && $uuid !== '') {
            return $this->user()->addresses()->where('uuid', $uuid)->exists();
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'type' => ['nullable', 'in:shipping,billing,both'],
            'label' => ['nullable', 'string', 'max:64'],
            'first_name' => [$required, 'string', 'max:100'],
            'last_name' => [$required, 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'line1' => [$required, 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => [$required, 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:16'],
            'country_code' => [$required, 'string', 'size:2'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
