<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Services\OrderPaymentStatusResolver;
use App\Domains\Payments\Models\Payment;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

class OrderPaymentStatusResolverTest extends TestCase
{
    use CreatesPaidOrders;

    public function test_cancelled_with_full_refund_shows_refunded_not_unpaid(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-PS2');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();

        $order->forceFill([
            'status' => OrderStatus::CANCELLED,
            'refunded_total' => $order->paid_total,
            'cancelled_at' => now(),
        ])->save();

        $payment->forceFill([
            'status' => Payment::STATUS_REFUNDED,
            'refunded_amount' => $payment->amount,
        ])->save();

        $resolver = app(OrderPaymentStatusResolver::class);
        $this->assertSame(PaymentStatus::REFUNDED, $resolver->resolve($order->fresh(['payments'])));
        $this->assertNotSame(PaymentStatus::fromOrderStatus(OrderStatus::CANCELLED), PaymentStatus::REFUNDED);
    }

    public function test_succeeded_refund_alone_does_not_imply_refunded_payment_status(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-PS4');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();

        $order->forceFill(['refunded_total' => 100])->save();
        $payment->forceFill(['status' => Payment::STATUS_CAPTURED])->save();

        $resolver = app(OrderPaymentStatusResolver::class);
        $this->assertSame(PaymentStatus::PAID, $resolver->resolve($order->fresh(['payments'])));
    }
}