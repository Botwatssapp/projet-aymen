<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Payments\Contracts\PaymentGatewayInterface;
use App\Domains\Payments\DataTransferObjects\WebhookResult;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Services\PaymentGatewayManager;
use App\Domains\Payments\Services\PaymentService;
use Illuminate\Http\Request;
use Mockery;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

final class PaymentWebhookRefundSafetyTest extends TestCase
{
    use CreatesPaidOrders;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_refund_webhook_does_not_mark_payment_refunded_without_ledger(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H6-WEBHOOK', OrderStatus::PAID);
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $payment->forceFill([
            'gateway_reference' => 'pi_test_refund_evt',
            'status' => Payment::STATUS_CAPTURED,
        ])->save();

        $gateway = Mockery::mock(PaymentGatewayInterface::class);
        $gateway->shouldReceive('verifyWebhook')->once()->andReturn(true);
        $gateway->shouldReceive('name')->andReturn('stripe');
        $gateway->shouldReceive('webhook')->once()->andReturn(new WebhookResult(
            handled: true,
            reference: 'pi_test_refund_evt',
            status: Payment::STATUS_REFUNDED,
            event: 'charge.refunded',
            payload: [],
        ));

        $manager = Mockery::mock(PaymentGatewayManager::class);
        $manager->shouldReceive('gateway')->with('stripe')->andReturn($gateway);

        $this->app->instance(PaymentGatewayManager::class, $manager);

        $service = app(PaymentService::class);
        $result = $service->handleWebhook('stripe', Request::create('/webhooks/stripe', 'POST'));

        $this->assertFalse($result['handled']);
        $this->assertSame('REFUND_WEBHOOK_REQUIRES_REFUND_LEDGER', $result['reason'] ?? null);

        $payment->refresh();
        $this->assertSame(Payment::STATUS_CAPTURED, $payment->status);
    }
}