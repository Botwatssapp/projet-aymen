<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Support\MoneyMinor;

final class RefundAmountCalculator
{
    public function __construct(
        private readonly OrderFinancialReconciliationService $reconciliation,
    ) {}

    public function refundableMinor(Order $order): int
    {
        $capture = $this->reconciliation->openCapturedMinor($order);
        $refunded = $this->reconciliation->refundedTotalMinor($order);

        return max(0, $capture - $refunded);
    }

    public function fullRefundMinor(Order $order): int
    {
        return $this->reconciliation->openCapturedMinor($order);
    }

    public function isFullRefundAmountAvailable(Order $order): bool
    {
        if (! $this->reconciliation->isReconciled($order)) {
            return false;
        }

        return $this->refundableMinor($order) === $this->fullRefundMinor($order)
            && $this->fullRefundMinor($order) > 0;
    }

    public function fullRefundDecimal(Order $order): string
    {
        return MoneyMinor::toDecimal($this->fullRefundMinor($order));
    }
}