<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Requests;

use App\Domains\Orders\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUpdateOrderStatusRequest extends FormRequest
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
        $values = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases());

        return [
            'status' => ['required', 'string', Rule::in($values)],
            'comment' => ['sometimes', 'nullable', 'string', 'max:500'],
            'payment_status' => ['prohibited'],
            'paid_total' => ['prohibited'],
            'grand_total' => ['prohibited'],
        ];
    }

    public function targetStatus(): OrderStatus
    {
        return OrderStatus::from((string) $this->validated('status'));
    }
}