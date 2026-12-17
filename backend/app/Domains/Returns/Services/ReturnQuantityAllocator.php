<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Returns\Enums\ReturnInspectionCondition;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Returns\Models\ReturnRequestItem;
use Illuminate\Support\Collection;

/**
 * Agrégats décision 34 — spec §5.1.
 */
final class ReturnQuantityAllocator
{
    /**
     * @return array<int, array{ordered_qty: int, allocated_qty: int, inspected_eligible_qty: int, remaining_returnable_qty: int}>
     */
    public function aggregatesForOrder(Order $order): array
    {
        $order->loadMissing(['items']);

        $byItem = [];
        foreach ($order->items as $item) {
            $byItem[(int) $item->getKey()] = [
                'ordered_qty' => (int) $item->quantity,
                'allocated_qty' => 0,
                'inspected_eligible_qty' => 0,
                'remaining_returnable_qty' => (int) $item->quantity,
            ];
        }

        $rows = $this->returnRowsForOrder((int) $order->getKey());

        foreach ($rows as $row) {
            $itemId = (int) $row->order_item_id;
            if (! isset($byItem[$itemId])) {
                continue;
            }

            $qty = (int) $row->quantity;
            $status = ReturnRequestStatus::from($row->status);
            $condition = $row->inspection_condition !== null
                ? ReturnInspectionCondition::from($row->inspection_condition)
                : null;

            if (in_array($status, ReturnRequestStatus::allocatedStatuses(), true)) {
                $byItem[$itemId]['allocated_qty'] += $qty;
            } elseif (in_array($status, [ReturnRequestStatus::CLOSED_ELIGIBLE, ReturnRequestStatus::RESTOCKED], true)
                && $condition !== null
                && $condition->isRefundEligible()) {
                $byItem[$itemId]['inspected_eligible_qty'] += $qty;
            }
        }

        foreach ($byItem as $itemId => $data) {
            $remaining = $data['ordered_qty'] - $data['inspected_eligible_qty'] - $data['allocated_qty'];
            $byItem[$itemId]['remaining_returnable_qty'] = max(0, $remaining);
        }

        return $byItem;
    }

    public function remainingReturnableQty(Order $order, int $orderItemId): int
    {
        return $this->aggregatesForOrder($order)[$orderItemId]['remaining_returnable_qty'] ?? 0;
    }

    /**
     * @return Collection<int, object>
     */
    private function returnRowsForOrder(int $orderId): Collection
    {
        return ReturnRequestItem::query()
            ->select([
                'return_request_items.order_item_id',
                'return_request_items.quantity',
                'return_requests.status',
                'return_inspections.condition as inspection_condition',
            ])
            ->join('return_requests', 'return_requests.id', '=', 'return_request_items.return_request_id')
            ->leftJoin('return_inspections', 'return_inspections.return_request_id', '=', 'return_requests.id')
            ->where('return_requests.order_id', $orderId)
            ->get();
    }
}