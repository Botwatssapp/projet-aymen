<?php

declare(strict_types=1);

namespace App\Domains\Users\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
            'role' => ['prohibited'],
            'roles' => ['prohibited'],
            'is_admin' => ['prohibited'],
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
            'locale' => ['sometimes', 'string', 'in:fr,en,ar'],
            'birth_date' => ['sometimes', 'nullable', 'date', 'before:today'],
            'gender' => ['sometimes', 'nullable', 'string', 'in:female,male,other,undisclosed'],
            'skin_type' => ['sometimes', 'nullable', 'string', 'max:32'],
            'hair_type' => ['sometimes', 'nullable', 'string', 'max:32'],
            'newsletter_opt_in' => ['sometimes', 'boolean'],
            'marketing_opt_in' => ['sometimes', 'boolean'],
        ];
    }
}
