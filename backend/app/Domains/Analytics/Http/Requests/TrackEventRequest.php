<?php

declare(strict_types=1);

namespace App\Domains\Analytics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $maxProps = (int) config('aurous.analytics.max_properties', 20);
        $maxLen = (int) config('aurous.analytics.max_property_length', 500);

        return [
            'name' => ['required', 'string', 'max:64', Rule::in(config('aurous.analytics.allowed_events', []))],
            'category' => ['nullable', 'string', 'max:32'],
            'session_id' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'url' => ['nullable', 'string', 'max:2048'],
            'referrer' => ['nullable', 'string', 'max:2048'],
            'properties' => ['nullable', 'array', 'max:'.$maxProps],
            'properties.*' => ['nullable', 'string', 'max:'.$maxLen],
            'occurred_at' => ['nullable', 'date'],
            'password' => ['prohibited'],
            'email' => ['prohibited'],
            'card' => ['prohibited'],
            'card_number' => ['prohibited'],
            'cvv' => ['prohibited'],
        ];
    }
}