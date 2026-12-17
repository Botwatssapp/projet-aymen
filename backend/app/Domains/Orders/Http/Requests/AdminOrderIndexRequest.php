<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Requests;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminOrderIndexRequest extends FormRequest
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
        $orderStatuses = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases());
        $paymentStatuses = array_map(fn (PaymentStatus $s) => $s->value, PaymentStatus::cases());

        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:64'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in($orderStatuses)],
            'payment_status' => ['sometimes', 'nullable', 'string', Rule::in($paymentStatuses)],
            'placed_from' => ['sometimes', 'nullable', 'date'],
            'placed_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:placed_from'],
            'sort' => ['sometimes', 'string', Rule::in(['placed_at', 'grand_total', 'order_number', 'status', 'created_at'])],
            'direction' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}