<?php

declare(strict_types=1);

namespace App\Domains\Analytics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TrackEventRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:64'],
            'category' => ['nullable', 'string', 'max:32'],
            'session_id' => ['nullable', 'string', 'max:64'],
            'url' => ['nullable', 'string', 'max:2048'],
            'referrer' => ['nullable', 'string', 'max:2048'],
            'properties' => ['nullable', 'array'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}
