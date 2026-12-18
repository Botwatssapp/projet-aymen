<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domains\Orders\Models\Order;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Models\Refund;
use App\Domains\Users\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\CreatesPaidOrders;

/**
 * Preuve MySQL 8.4 : index unique refunds_uq_one_succeeded_per_order (colonne VIRTUAL).
 * Ne valide pas la contrainte sous SQLite.
 */
final class RefundsH2MysqlUniqueConstraintTest extends MysqlH2IntegrationTestCase
{
    use CreatesPaidOrders;

    public function test_mysql_reports_virtual_generated_guard_and_unique_index(): void
    {
        $column = DB::selectOne(
            'SELECT EXTRA FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            ['refunds', 'succeeded_order_id_guard'],
        );
        $this->assertStringContainsString('VIRTUAL', (string) ($column->EXTRA ?? ''));

        $index = DB::select(
            'SHOW INDEX FROM refunds WHERE Key_name = ?',
            ['refunds_uq_one_succeeded_per_order'],
        );
        $this->assertCount(1, $index);
        $this->assertSame(0, (int) $index[0]->Non_unique);
        $this->assertSame('succeeded_order_id_guard', $index[0]->Column_name);
    }

    public function test_first_succeeded_refund_per_order_is_inserted(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-MYSQL-ONE');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'mysql-succ-1'));

        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_second_succeeded_refund_for_same_order_is_rejected_by_unique_index(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-MYSQL-DUP');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'mysql-dup-a'));

        try {
            Refund::create($this->refundRow($payment, $order, $staff, 'succeeded', 'mysql-dup-b'));
            $this->fail('Un second remboursement succeeded aurait dû violer refunds_uq_one_succeeded_per_order.');
        } catch (QueryException $e) {
            $this->assertSame('23000', $e->errorInfo[0] ?? null);
            $this->assertContains((int) ($e->errorInfo[1] ?? 0), [1062, 1169], 'Violation unicité MySQL attendue (1062).');
            $message = strtolower($e->getMessage());
            $this->assertTrue(
                str_contains($message, 'refunds_uq_one_succeeded_per_order')
                    || str_contains($message, 'succeeded_order_id_guard'),
                'Le message d\'erreur doit référencer la contrainte H2.',
            );
        }
    }

    public function test_multiple_non_succeeded_refunds_per_order_remain_allowed(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-H2-MYSQL-PEND');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        Refund::create($this->refundRow($payment, $order, $staff, 'pending', 'mysql-p1'));
        Refund::create($this->refundRow($payment, $order, $staff, 'pending', 'mysql-p2'));
        Refund::create($this->refundRow($payment, $order, $staff, 'failed', 'mysql-f1'));

        $this->assertSame(2, Refund::query()->where('order_id', $order->getKey())->where('status', 'pending')->count());
        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'failed')->count());
        $this->assertSame(0, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_two_orders_may_each_have_one_succeeded_refund(): void
    {
        $orderA = $this->createPaidOrderWithCapture('ORD-H2-MYSQL-A');
        $orderB = $this->createPaidOrderWithCapture('ORD-H2-MYSQL-B');
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $paymentA = Payment::query()->where('order_id', $orderA->getKey())->firstOrFail();
        $paymentB = Payment::query()->where('order_id', $orderB->getKey())->firstOrFail();

        Refund::create($this->refundRow($paymentA, $orderA, $staff, 'succeeded', 'mysql-a'));
        Refund::create($this->refundRow($paymentB, $orderB, $staff, 'succeeded', 'mysql-b'));

        $this->assertSame(1, Refund::query()->where('order_id', $orderA->getKey())->where('status', 'succeeded')->count());
        $this->assertSame(1, Refund::query()->where('order_id', $orderB->getKey())->where('status', 'succeeded')->count());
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
            'idempotency_key' => 'h2-mysql-'.$idempotencySuffix.'-'.Str::uuid(),
            'failure_code' => $status === 'failed' ? 'TEST_FAILURE' : null,
            'failure_message' => $status === 'failed' ? 'Test' : null,
            'user_id' => $staff->getKey(),
            'initiated_by_user_id' => $staff->getKey(),
            'confirmed_at' => $status === 'succeeded' ? now() : null,
        ];
    }
}