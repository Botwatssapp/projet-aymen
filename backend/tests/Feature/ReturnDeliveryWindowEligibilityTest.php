<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Returns\Services\FullOrderReturnEligibilityService;
use App\Domains\Returns\Services\ReturnDeliveryWindowEligibility;
use Illuminate\Support\Carbon;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

final class ReturnDeliveryWindowEligibilityTest extends TestCase
{
    use CreatesPaidOrders;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_within_seven_calendar_days_after_delivery(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10 12:00:00', 'Africa/Casablanca'));

        $order = $this->createPaidOrderWithCapture('ORD-WIN-OK', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => Carbon::parse('2026-06-03 09:15:00', 'Africa/Casablanca')])->save();

        $window = app(ReturnDeliveryWindowEligibility::class);
        $this->assertTrue($window->isWithinWindow($order->fresh()));
        $this->assertNull($window->blockingReason($order->fresh()));
    }

    public function test_last_moment_on_deadline_day_is_allowed(): void
    {
        $delivered = Carbon::parse('2026-06-01 16:00:00', 'Africa/Casablanca');
        $order = $this->createPaidOrderWithCapture('ORD-WIN-EDGE', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => $delivered])->save();

        $window = app(ReturnDeliveryWindowEligibility::class);
        $deadline = $window->deadlineAt($order->fresh());
        $this->assertNotNull($deadline);

        Carbon::setTestNow($deadline);
        $this->assertTrue($window->isWithinWindow($order->fresh()));
    }

    public function test_after_deadline_blocks_with_return_window_expired(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-20 10:00:00', 'Africa/Casablanca'));

        $order = $this->createPaidOrderWithCapture('ORD-WIN-LATE', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => Carbon::parse('2026-06-01 10:00:00', 'Africa/Casablanca')])->save();

        $window = app(ReturnDeliveryWindowEligibility::class);
        $this->assertFalse($window->isWithinWindow($order->fresh()));
        $this->assertSame('RETURN_WINDOW_EXPIRED', $window->blockingReason($order->fresh()));
    }

    public function test_missing_delivery_date_blocks_refund_eligibility(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-WIN-NO-DATE', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => null])->save();

        $reasons = app(FullOrderReturnEligibilityService::class)->blockingReasons($order->fresh());
        $this->assertContains('RETURN_WINDOW_EXPIRED', $reasons);
    }
}