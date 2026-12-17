<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Models\Refund;
use App\Domains\Payments\Services\OrderFinancialReconciliationService;
use App\Domains\Payments\Services\RefundAmountCalculator;

final class FullOrderReturnEligibilityService
{
    public function __construct(
        private readonly ReturnQuantityAllocator $allocator,
        private readonly OrderFinancialReconciliationService $reconciliation,
        private readonly RefundAmountCalculator $amounts,
        private readonly ReturnDeliveryWindowEligibility $returnWindow,
    ) {}

    /**
     * @return array<int, array{ordered_qty: int, allocated_qty: int, inspected_eligible_qty: int, remaining_returnable_qty: int}>
     */
    public function coverageSummary(Order $order): array
    {
        return $this->allocator->aggregatesForOrder($order);
    }

  /**
   * @return list<string>
   */
    public function blockingReasons(Order $order): array
    {
        $reasons = [];

        $order->loadMissing('items');

        if ($order->items->isEmpty()) {
            $reasons[] = 'RETURN_COVERAGE_INCOMPLETE';
        }

        $summary = $this->coverageSummary($order);

        foreach ($order->items as $item) {
            $itemId = (int) $item->getKey();
            $line = $summary[$itemId] ?? null;
            if ($line === null || $line['inspected_eligible_qty'] < $line['ordered_qty']) {
                $reasons[] = 'RETURN_COVERAGE_INCOMPLETE';
                break;
            }
        }

        foreach ($summary as $line) {
            if ($line['allocated_qty'] > 0 && $line['inspected_eligible_qty'] < $line['ordered_qty']) {
                $reasons[] = 'RETURN_ALLOCATION_IN_PROGRESS';
                break;
            }
        }

        if ($this->hasSucceededRefund($order)) {
            $reasons[] = 'REFUND_ALREADY_SUCCEEDED';
        }

        if (! $this->reconciliation->isReconciled($order)) {
            $reasons[] = 'PAYMENT_RECONCILIATION_REQUIRED';
        }

        if (! $this->amounts->isFullRefundAmountAvailable($order)) {
            $reasons[] = 'CAPTURE_REFUND_AMOUNT_MISMATCH';
        }

        if ($order->status !== OrderStatus::DELIVERED) {
            $reasons[] = 'ORDER_NOT_DELIVERED';
        }

        if ($order->user_id === null) {
            $reasons[] = 'GUEST_RETURN_NOT_SUPPORTED';
        }

        $windowReason = $this->returnWindow->blockingReason($order);
        if ($windowReason !== null) {
            $reasons[] = $windowReason;
        }

        return array_values(array_unique($reasons));
    }

    public function canExecuteFullRefund(Order $order): bool
    {
        if ($this->blockingReasons($order) !== []) {
            return false;
        }

        $summary = $this->coverageSummary($order);
        foreach ($order->items as $item) {
            $itemId = (int) $item->getKey();
            $line = $summary[$itemId];
            if ($line['inspected_eligible_qty'] !== $line['ordered_qty']) {
                return false;
            }
        }

        return true;
    }

    private function hasSucceededRefund(Order $order): bool
    {
        return Refund::query()
            ->where('order_id', $order->getKey())
            ->where('status', 'succeeded')
            ->exists();
    }
}