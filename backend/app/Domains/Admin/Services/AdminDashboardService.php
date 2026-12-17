<?php

declare(strict_types=1);

namespace App\Domains\Admin\Services;

use App\Domains\Auth\Models\Role;
use App\Domains\Catalog\Models\Product;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Agrégats lecture seule pour le tableau de bord admin (données réelles uniquement).
 */
class AdminDashboardService
{
    /** @var list<OrderStatus> */
    private const PENDING_STATUSES = [
        OrderStatus::PENDING,
        OrderStatus::PAYMENT_PENDING,
    ];

    /** Statuts considérés comme ventes réalisées (hors annulées / impayées / remboursées). */
    /** @var list<OrderStatus> */
    private const REVENUE_STATUSES = [
        OrderStatus::PAID,
        OrderStatus::PROCESSING,
        OrderStatus::SHIPPED,
        OrderStatus::DELIVERED,
    ];

    /**
     * @return array<string, mixed>
     */
    public function build(string $currencyFallback = 'MAD'): array
    {
        $summary = $this->buildSummary($currencyFallback);
        $revenueStatuses = $this->revenueStatusValues();
        $paidOrdersCount = Order::query()->whereIn('status', $revenueStatuses)->count();

        $totalSales = (float) ($summary['total_sales'] ?? 0);
        $averageOrderValue = $paidOrdersCount > 0
            ? round($totalSales / $paidOrdersCount, 2)
            : 0.0;

        return array_merge($summary, [
            'paid_orders_count' => $paidOrdersCount,
            'average_order_value' => $averageOrderValue,
            'sales_trend' => $this->buildSalesTrend($revenueStatuses, (string) $summary['currency']),
            'recent_orders' => $this->buildRecentOrders(),
        ]);
    }

    /**
     * @return array<string, int|float|string>
     */
    private function buildSummary(string $currencyFallback): array
    {
        $pendingValues = array_map(fn (OrderStatus $s) => $s->value, self::PENDING_STATUSES);
        $revenueValues = $this->revenueStatusValues();

        $totalOrders = Order::query()->count();
        $pendingOrders = Order::query()->whereIn('status', $pendingValues)->count();

        $totalCustomers = User::query()
            ->whereHas('roles', fn ($q) => $q->where('slug', Role::CUSTOMER))
            ->count();

        $publishedProducts = Product::query()->published()->count();

        $salesQuery = Order::query()->whereIn('status', $revenueValues);
        $totalSales = (float) ($salesQuery->clone()->sum('grand_total') ?? 0);

        $currency = (string) ($salesQuery->clone()->value('currency') ?? $currencyFallback);
        if ($currency === '') {
            $currency = $currencyFallback;
        }

        return [
            'total_orders' => $totalOrders,
            'pending_orders' => $pendingOrders,
            'total_customers' => $totalCustomers,
            'published_products' => $publishedProducts,
            'total_sales' => round($totalSales, 2),
            'currency' => $currency,
        ];
    }

    /**
     * @param  list<string>  $revenueStatuses
     * @return list<array{date: string, label: string, total: float, currency: string}>
     */
    private function buildSalesTrend(array $revenueStatuses, string $currency): array
    {
        $days = collect(range(6, 0))->map(fn (int $offset) => Carbon::today()->subDays($offset));

        /** @var Collection<string, float> $totalsByDate */
        $totalsByDate = Order::query()
            ->whereIn('status', $revenueStatuses)
            ->whereNotNull('placed_at')
            ->where('placed_at', '>=', Carbon::today()->subDays(6)->startOfDay())
            ->selectRaw('DATE(placed_at) as day, SUM(grand_total) as daily_total')
            ->groupBy('day')
            ->pluck('daily_total', 'day')
            ->map(fn ($value) => (float) $value);

        return $days->map(function (Carbon $day) use ($totalsByDate, $currency) {
            $key = $day->toDateString();

            return [
                'date' => $key,
                'label' => mb_strtoupper($day->isoFormat('ddd')),
                'total' => round((float) ($totalsByDate[$key] ?? 0), 2),
                'currency' => $currency,
            ];
        })->values()->all();
    }

    /**
     * Commandes récentes sans données personnelles client.
     *
     * @return list<array<string, string|float|int>>
     */
    private function buildRecentOrders(): array
    {
        return Order::query()
            ->withCount('items')
            ->with(['items' => fn ($q) => $q->orderBy('id')->limit(1)])
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function (Order $order) {
                $firstItem = $order->items->first();

                return [
                    'order_number' => $order->order_number,
                    'status' => $order->status->value,
                    'grand_total' => (float) $order->grand_total,
                    'currency' => $order->currency,
                    'placed_at' => $order->placed_at?->toIso8601String(),
                    'items_count' => (int) $order->items_count,
                    'line_preview' => $firstItem?->name ?? '',
                ];
            })
            ->all();
    }

    /**
     * @return list<string>
     */
    private function revenueStatusValues(): array
    {
        return array_map(fn (OrderStatus $s) => $s->value, self::REVENUE_STATUSES);
    }
}