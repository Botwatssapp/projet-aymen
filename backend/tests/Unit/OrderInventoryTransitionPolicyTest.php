<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Services\OrderInventoryTransitionPolicy;
use PHPUnit\Framework\TestCase;

class OrderInventoryTransitionPolicyTest extends TestCase
{
    private OrderInventoryTransitionPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new OrderInventoryTransitionPolicy;
    }

    public function test_payment_failed_never_releases(): void
    {
        $this->assertFalse(
            $this->policy->shouldReleaseUncommittedReservation(OrderStatus::PENDING, OrderStatus::PAYMENT_FAILED),
        );
        $this->assertFalse(
            $this->policy->shouldReleaseUncommittedReservation(OrderStatus::PAYMENT_PENDING, OrderStatus::PAYMENT_FAILED),
        );
    }

    public function test_cancelled_releases_from_various_states(): void
    {
        foreach ([OrderStatus::PENDING, OrderStatus::PAYMENT_PENDING, OrderStatus::PAYMENT_FAILED] as $from) {
            $this->assertTrue(
                $this->policy->shouldReleaseUncommittedReservation($from, OrderStatus::CANCELLED),
                $from->value,
            );
        }
    }

    public function test_paid_and_payment_pending_do_not_release(): void
    {
        $this->assertFalse(
            $this->policy->shouldReleaseUncommittedReservation(OrderStatus::PENDING, OrderStatus::PAYMENT_PENDING),
        );
        $this->assertFalse(
            $this->policy->shouldReleaseUncommittedReservation(OrderStatus::PAYMENT_FAILED, OrderStatus::PAYMENT_PENDING),
        );
        $this->assertFalse(
            $this->policy->shouldReleaseUncommittedReservation(OrderStatus::PAYMENT_PENDING, OrderStatus::PAID),
        );
    }

    public function test_cancelled_from_paid_lifecycle_does_not_release(): void
    {
        foreach (
            [
                OrderStatus::PAID,
                OrderStatus::PROCESSING,
                OrderStatus::SHIPPED,
                OrderStatus::DELIVERED,
            ] as $from
        ) {
            $this->assertFalse(
                $this->policy->shouldReleaseUncommittedReservation($from, OrderStatus::CANCELLED),
                $from->value,
            );
        }
    }
}