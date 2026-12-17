<?php

declare(strict_types=1);

namespace App\Domains\Payments\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Support\MoneyMinor;

final class OrderFinancialReconciliationService
{
    public function successfulCaptureMinor(Order $order): int
    {
        return (int) Payment::query()
            ->where('order_id', $order->getKey())
            ->whereIn('status', [
                Payment::STATUS_CAPTURED,
                Payment::STATUS_REFUNDED,
            ])
            ->get()
            ->sum(fn (Payment $payment) => MoneyMinor::fromDecimal($payment->amount));
    }

    public function openCapturedMinor(Order $order): int
    {
        return (int) Payment::query()
            ->where('order_id', $order->getKey())
            ->where('status', Payment::STATUS_CAPTURED)
            ->get()
            ->sum(fn (Payment $payment) => MoneyMinor::fromDecimal($payment->amount));
    }

    public function paidTotalMinor(Order $order): int
    {
        return MoneyMinor::fromDecimal($order->paid_total ?? 0);
    }

    public function refundedTotalMinor(Order $order): int
    {
        return MoneyMinor::fromDecimal($order->refunded_total ?? 0);
    }

    public function isReconciled(Order $order): bool
    {
        $hasPartialRefundState = Payment::query()
            ->where('order_id', $order->getKey())
            ->where('status', Payment::STATUS_PARTIALLY_REFUNDED)
            ->exists();

        if ($hasPartialRefundState) {
            return false;
        }

        $openCapture = $this->openCapturedMinor($order);
        $paid = $this->paidTotalMinor($order);

        if ($openCapture > 0 && $openCapture !== $paid) {
            return false;
        }

        if ($openCapture === 0 && $paid > 0) {
            $historicalCapture = $this->successfulCaptureMinor($order);
            if ($historicalCapture !== $paid) {
                return false;
            }
        }

        if ($openCapture === 0 && $paid === 0) {
            return true;
        }

        $capturedPayments = Payment::query()
            ->where('order_id', $order->getKey())
            ->whereIn('status', [Payment::STATUS_CAPTURED, Payment::STATUS_REFUNDED])
            ->get(['currency']);

        if ($capturedPayments->isEmpty()) {
            return $paid === 0;
        }

        $orderCurrency = strtoupper((string) $order->currency);

        foreach ($capturedPayments as $payment) {
            if (strtoupper((string) $payment->currency) !== $orderCurrency) {
                return false;
            }
        }

        return true;
    }
}