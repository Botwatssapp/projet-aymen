<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Models\Refund;
use App\Domains\Users\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Integration\MysqlH2IntegrationTestCase;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

/**
 * H2 — invariant un seul succeeded / commande.
 *
 * La contrainte MySQL (colonne générée) n’est pas appliquée sous SQLite :memory: ;
 * les tests DB stricts sont ignorés si {@see succeeded_order_id_guard} est absent.
 */
class RefundsH2SucceededUniquenessTest extends TestCase
{
    use CreatesPaidOrders;

    public function test_multiple_pending_refunds_per_order_are_allowed(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-PEND-A');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'pending', 'pend-1'));
        Refund::create($this->refundRow($payment, $order, $staff, 'pending', 'pend-2'));

        $this->assertSame(2, Refund::query()->where('order_id', $order->getKey())->where('status', 'pending')->count());
    }

    public function test_multiple_failed_refunds_per_order_are_allowed(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-FAIL-A');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'failed', 'fail-1'));
        Refund::create($this->refundRow($payment, $order, $staff, 'failed', 'fail-2'));

        $this->assertSame(2, Refund::query()->where('order_id', $order->getKey())->where('status', 'failed')->count());
    }

    public function test_one_succeeded_refund_per_order_is_allowed(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-SUCC-ONE');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'succ-1'));

        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_different_orders_may_each_have_one_succeeded_refund(): void
    {
        $orderA = $this->createPaidOrderWithCapture('ORD-H2-SUCC-A');
        $orderB = $this->createPaidOrderWithCapture('ORD-H2-SUCC-B');
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $paymentA = Payment::query()->where('order_id', $orderA->getKey())->firstOrFail();
        $paymentB = Payment::query()->where('order_id', $orderB->getKey())->firstOrFail();

        Refund::create($this->refundRow($paymentA, $orderA, $staff, 'succeeded', 'succ-a'));
        Refund::create($this->refundRow($paymentB, $orderB, $staff, 'succeeded', 'succ-b'));

        $this->assertSame(1, Refund::query()->where('order_id', $orderA->getKey())->where('status', 'succeeded')->count());
        $this->assertSame(1, Refund::query()->where('order_id', $orderB->getKey())->where('status', 'succeeded')->count());
    }

    public function test_second_succeeded_refund_for_same_order_is_rejected_when_h2_column_present(): void
    {
        if (! Schema::hasColumn('refunds', 'succeeded_order_id_guard')) {
            $this->markTestSkipped(
                'Colonne H2 absente (SQLite :memory:) — preuve MySQL : tests/Integration avec phpunit.mysql-h2.xml.',
            );
        }

        if (
            Schema::getConnection()->getDriverName() === 'mysql'
            && (string) config('database.connections.mysql.database') !== MysqlH2IntegrationTestCase::ISOLATED_DATABASE
        ) {
            $this->markTestSkipped(
                'Ne pas exécuter la preuve SQL H2 sur la base locale — utiliser RefundsH2MysqlUniqueConstraintTest (aurous_h2_test).',
            );
        }

        $order = $this->createPaidOrderWithCapture('ORD-H2-SUCC-DUP');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'succ-first'));

        $this->expectException(QueryException::class);

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'succ-second'));
    }

    public function test_preflight_reports_duplicate_succeeded_refunds_without_modifying_data(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-PREFLIGHT');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'dup-1'));
        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'dup-2'));

        $exitCode = Artisan::call('refunds:preflight-succeeded-duplicates', ['--json' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('"affected_orders": 1', $output);
        $this->assertSame(2, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_preflight_succeeds_when_no_duplicates(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-PREFLIGHT-OK');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'ok-1'));

        $exitCode = Artisan::call('refunds:preflight-succeeded-duplicates');
        $this->assertSame(0, $exitCode);
    }

    public function test_refund_service_still_returns_409_for_second_api_attempt(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-API-409');
        $token = $this->adminToken();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', 'h2-first-'.Str::uuid())
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-H2-1',
                'gateway_payload' => ['proof' => 'one'],
            ])
            ->assertOk();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', 'h2-second-'.Str::uuid())
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-H2-2',
                'gateway_payload' => ['proof' => 'two'],
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'REFUND_ALREADY_SUCCEEDED');

        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function refundRow(
        Payment $payment,
        Order $order,
        User $staff,
        string $status,
        string $idempotencySuffix,
    ): array {
        return [
            'payment_id' => $payment->getKey(),
            'order_id' => $order->getKey(),
            'amount' => $order->paid_total,
            'currency' => $order->currency,
            'status' => $status,
            'channel' => RefundChannel::MANUAL->value,
            'refund_context' => RefundContext::PRE_SHIPMENT_CANCELLATION->value,
            'idempotency_key' => 'h2-'.$idempotencySuffix.'-'.Str::uuid(),
            'failure_code' => $status === 'failed' ? 'TEST_FAILURE' : null,
            'failure_message' => $status === 'failed' ? 'Test' : null,
            'user_id' => $staff->getKey(),
            'initiated_by_user_id' => $staff->getKey(),
            'confirmed_at' => $status === 'succeeded' ? now() : null,
        ];
    }

    private function adminToken(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@aurous.test',
            'password' => 'SecretAdmin123!',
            'device_name' => 'phpunit',
        ]);

        return (string) $response->json('data.token');
    }
}