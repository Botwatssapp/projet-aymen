<?php

declare(strict_types=1);

namespace App\Domains\Payments\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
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
            'method' => ['required', 'string', 'exists:payment_methods,code'],
            'payload' => ['nullable', 'array'],
            // Garde-fou : aucune donnée de carte ne doit être envoyée au backend.
            'payload.card_number' => ['prohibited'],
            'payload.cvv' => ['prohibited'],
            'payload.cvc' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payload.card_number.prohibited' => 'Les données de carte ne doivent jamais transiter par notre serveur.',
            'payload.cvv.prohibited' => 'Les données de carte ne doivent jamais transiter par notre serveur.',
            'payload.cvc.prohibited' => 'Les données de carte ne doivent jamais transiter par notre serveur.',
        ];
    }
}
