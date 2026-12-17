<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Orders\Models\Order;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Fondation allocation quantités (déc. 34) — création de demandes en Phase 3.
 */
final class ReturnRequestAllocationService
{
    public function __construct(
        private readonly ReturnQuantityAllocator $allocator,
    ) {}

    /**
     * @param  list<array{order_item_id: int, quantity: int}>  $items
     */
    public function assertCanAllocate(Order $order, array $items): void
    {
        DB::transaction(function () use ($order, $items): void {
            Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            $aggregates = $this->allocator->aggregatesForOrder($order);

            $violations = [];

            foreach ($items as $line) {
                $itemId = (int) $line['order_item_id'];
                $requested = (int) $line['quantity'];

                if ($requested < 1) {
                    $violations[$itemId] = $requested;
                    continue;
                }

                $remaining = $aggregates[$itemId]['remaining_returnable_qty'] ?? 0;

                if ($requested > $remaining) {
                    $violations[$itemId] = [
                        'requested' => $requested,
                        'remaining_returnable_qty' => $remaining,
                    ];
                }
            }

            if ($violations !== []) {
                throw new DomainException(
                    'Quantité demandée supérieure au quota retournable restant.',
                    422,
                    'RETURN_QUANTITY_EXCEEDS_REMAINING',
                    ['violations' => $violations],
                );
            }
        });
    }
}