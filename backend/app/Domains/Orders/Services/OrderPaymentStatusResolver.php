<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Services\OrderFinancialReconciliationService;

final class OrderPaymentStatusResolver
{
    public function __construct(
        private readonly OrderFinancialReconciliationService $reconciliation,
    ) {}

    public function resolve(Order $order): PaymentStatus
    {
        $order->loadMissing('payments');

        $paidMinor = $this->reconciliation->paidTotalMinor($order);
        $openCaptureMinor = $this->reconciliation->openCapturedMinor($order);
        $historicalCaptureMinor = $this->reconciliation->successfulCaptureMinor($order);
        $refundedMinor = $this->reconciliation->refundedTotalMinor($order);

        if ($this->shouldShowRefunded($order, $paidMinor, $historicalCaptureMinor, $refundedMinor)) {
            return PaymentStatus::REFUNDED;
        }

        if ($openCaptureMinor > 0) {
            $hasPending = $order->payments->contains(
                fn (Payment $p) => $p->status === Payment::STATUS_PENDING
            );

            if ($hasPending && $order->status === OrderStatus::PAYMENT_PENDING && $refundedMinor === 0) {
                return PaymentStatus::PENDING;
            }

            return PaymentStatus::PAID;
        }

        if ($order->status === OrderStatus::PAYMENT_FAILED) {
            return PaymentStatus::FAILED;
        }

        if ($order->status === OrderStatus::PAYMENT_PENDING) {
            return PaymentStatus::PENDING;
        }

        return PaymentStatus::UNPAID;
    }

    private function shouldShowRefunded(
        Order $order,
        int $paidMinor,
        int $captureMinor,
        int $refundedMinor,
    ): bool {
        if (! $this->reconciliation->isReconciled($order)) {
            return false;
        }

        if ($captureMinor <= 0 || $paidMinor <= 0) {
            return false;
        }

        if ($refundedMinor !== $captureMinor || $captureMinor !== $paidMinor) {
            return false;
        }

        if ($order->payments->contains(fn (Payment $p) => $p->status === Payment::STATUS_CAPTURED)) {
            return false;
        }

        return $order->payments->contains(fn (Payment $p) => $p->status === Payment::STATUS_REFUNDED);
    }
}