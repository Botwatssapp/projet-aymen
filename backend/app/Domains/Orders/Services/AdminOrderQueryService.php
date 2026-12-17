<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class AdminOrderQueryService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Order::query()
            ->with([
                'items' => fn ($q) => $q->orderBy('id')->limit(1),
                'addresses' => fn ($q) => $q->where('type', 'shipping'),
            ]);

        if (! empty($filters['q'])) {
            $term = (string) $filters['q'];
            $query->where('order_number', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $term).'%');
        }

        if (! empty($filters['status'])) {
            $status = strtoupper((string) $filters['status']);
            $query->where('status', $status);
        }

        if (! empty($filters['payment_status'])) {
            $this->applyPaymentStatusFilter($query, (string) $filters['payment_status']);
        }

        if (! empty($filters['placed_from'])) {
            $query->whereDate('placed_at', '>=', $filters['placed_from']);
        }

        if (! empty($filters['placed_to'])) {
            $query->whereDate('placed_at', '<=', $filters['placed_to']);
        }

        $sort = (string) ($filters['sort'] ?? 'placed_at');
        $direction = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $allowedSort = ['placed_at', 'grand_total', 'order_number', 'status', 'created_at'];

        if (! in_array($sort, $allowedSort, true)) {
            $sort = 'placed_at';
        }

        $query->orderBy($sort, $direction);

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 50);

        return $query->paginate($perPage)->withQueryString();
    }

    private function applyPaymentStatusFilter(Builder $query, string $paymentStatus): void
    {
        $key = strtolower($paymentStatus);

        $statuses = match ($key) {
            PaymentStatus::UNPAID->value => [OrderStatus::PENDING],
            PaymentStatus::PENDING->value => [OrderStatus::PAYMENT_PENDING],
            PaymentStatus::PAID->value => [
                OrderStatus::PAID,
                OrderStatus::PROCESSING,
                OrderStatus::SHIPPED,
                OrderStatus::DELIVERED,
            ],
            PaymentStatus::FAILED->value => [OrderStatus::PAYMENT_FAILED],
            PaymentStatus::REFUNDED->value => 'refunded_resolver',
            default => [],
        };

        if ($statuses === []) {
            return;
        }

        if ($statuses === 'refunded_resolver') {
            $query->where('paid_total', '>', 0)
                ->whereColumn('refunded_total', '>=', 'paid_total')
                ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'captured'));

            return;
        }

        $query->whereIn('status', array_map(fn (OrderStatus $s) => $s->value, $statuses));
    }
}