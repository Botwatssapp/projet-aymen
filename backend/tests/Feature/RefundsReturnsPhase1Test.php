<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderPaymentStatusResolver;
use App\Domains\Payments\Enums\RefundChannel;
use App\Domains\Payments\Enums\RefundContext;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Models\Refund;
use App\Domains\Returns\Enums\ReturnInspectionCondition;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Returns\Models\ReturnInspection;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Returns\Models\ReturnRequestItem;
use App\Domains\Returns\Services\FullOrderReturnEligibilityService;
use App\Domains\Returns\Services\ReturnQuantityAllocator;
use App\Domains\Returns\Services\ReturnRequestAllocationService;
use App\Domains\Users\Models\User;
use Illuminate\Support\Str;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

class RefundsReturnsPhase1Test extends TestCase
{
    use CreatesPaidOrders;

    public function test_refund_endpoint_requires_orders_refund_permission(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-REF-403');
        $token = $this->managerWithPermissions(['orders.view']);

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-1',
                'gateway_payload' => ['proof' => 'bank-transfer'],
            ])
            ->assertForbidden();
    }

    public function test_manual_pre_shipment_refund_decision_33(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-PRE-33');
        $token = $this->adminToken();

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', 'idem-pre-33-1')
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-PRE-33',
                'gateway_payload' => ['proof' => 'transfer-ok'],
            ])
            ->assertOk();

        $response->assertJsonPath('data.status', 'succeeded');

        $order->refresh();
        $this->assertSame(OrderStatus::CANCELLED, $order->status);
        $this->assertEqualsWithDelta(230.0, (float) $order->refunded_total, 0.001);

        $resolver = app(OrderPaymentStatusResolver::class);
        $this->assertSame(PaymentStatus::REFUNDED, $resolver->resolve($order));
    }

    public function test_psp_refund_rejected_when_not_verified(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-PSP-REJ');
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::PSP->value,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PSP_REFUND_NOT_VERIFIED');

        $this->assertSame(0, Refund::query()->where('status', 'succeeded')->count());
        $order->refresh();
        $this->assertSame(OrderStatus::PAID, $order->status);
    }

    public function test_cmi_refund_channel_returns_422(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-CMI', gateway: 'cmi');
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'N/A',
                'gateway_payload' => ['note' => 'should not run for cmi payment row'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'CMI_REFUND_NOT_SUPPORTED_V1');
    }

    public function test_payment_reconciliation_blocks_refund_when_mismatch(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-MISMATCH');
        $order->forceFill(['paid_total' => 300])->save();
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-X',
                'gateway_payload' => ['proof' => 'x'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'PAYMENT_RECONCILIATION_REQUIRED');
    }

    public function test_odr3_same_reviewer_cannot_approve(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-ODR3');
        $order->forceFill(['paid_total' => 300])->save();

        $admin = User::where('email', 'admin@aurous.test')->firstOrFail();
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/reconciliation/propose', [
                'notes' => 'Écart documenté',
                'evidence_refs' => ['ticket-1'],
            ])
            ->assertOk();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/reconciliation/approve', [
                'notes' => 'Revue',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'RECONCILIATION_SAME_REVIEWER_FORBIDDEN');
    }

    public function test_refund_idempotency_key_returns_same_outcome(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-IDEM');
        $token = $this->adminToken();
        $key = 'idem-key-'.Str::uuid();

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-IDEM',
                'gateway_payload' => ['proof' => 'ok'],
            ])
            ->assertOk()
            ->json('data.id');

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-IDEM',
                'gateway_payload' => ['proof' => 'ok'],
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $first);

        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_post_return_full_refund_blocked_without_full_coverage(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-PARTIAL', OrderStatus::DELIVERED);
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/refunds', [
                'context' => RefundContext::POST_RETURN_FULL->value,
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-FULL',
                'gateway_payload' => ['proof' => 'x'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'RETURN_COVERAGE_INCOMPLETE');
    }

    public function test_decision_34_allocation_remaining_quantity(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-D34-ALLOC', OrderStatus::DELIVERED);
        $item = $order->items->firstOrFail();

        $allocator = app(ReturnQuantityAllocator::class);
        $line = $allocator->aggregatesForOrder($order)[(int) $item->getKey()];
        $this->assertSame(2, $line['ordered_qty']);
        $this->assertSame(2, $line['remaining_returnable_qty']);

        $request = ReturnRequest::create([
            'order_id' => $order->getKey(),
            'user_id' => $order->user_id,
            'status' => ReturnRequestStatus::PENDING,
            'reason' => 'Test allocation',
            'delivery_deadline_at' => now()->addDays(7),
        ]);

        ReturnRequestItem::create([
            'return_request_id' => $request->getKey(),
            'order_item_id' => $item->getKey(),
            'quantity' => 1,
        ]);

        $after = $allocator->aggregatesForOrder($order->fresh())[(int) $item->getKey()];
        $this->assertSame(1, $after['allocated_qty']);
        $this->assertSame(1, $after['remaining_returnable_qty']);

        $allocation = app(ReturnRequestAllocationService::class);
        $allocation->assertCanAllocate($order->fresh(), [
            ['order_item_id' => (int) $item->getKey(), 'quantity' => 1],
        ]);

    }

    public function test_allocation_rejects_quantity_exceeding_remaining(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-D34-EXC', OrderStatus::DELIVERED);
        $item = $order->items->firstOrFail();

        $request = ReturnRequest::create([
            'order_id' => $order->getKey(),
            'user_id' => $order->user_id,
            'status' => ReturnRequestStatus::PENDING,
            'reason' => 'Test',
            'delivery_deadline_at' => now()->addDays(7),
        ]);

        ReturnRequestItem::create([
            'return_request_id' => $request->getKey(),
            'order_item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        $this->expectException(\App\Support\Exceptions\DomainException::class);
        app(ReturnRequestAllocationService::class)->assertCanAllocate($order->fresh(), [
            ['order_item_id' => (int) $item->getKey(), 'quantity' => 1],
        ]);
    }

    public function test_full_refund_eligible_when_all_quantities_closed_eligible(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-D34-FULL', OrderStatus::DELIVERED);
        $item = $order->items->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $request = ReturnRequest::create([
            'order_id' => $order->getKey(),
            'user_id' => $order->user_id,
            'status' => ReturnRequestStatus::CLOSED_ELIGIBLE,
            'reason' => 'Retour complet',
            'delivery_deadline_at' => now()->addDays(7),
            'received_at' => now(),
        ]);

        ReturnRequestItem::create([
            'return_request_id' => $request->getKey(),
            'order_item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        ReturnInspection::create([
            'return_request_id' => $request->getKey(),
            'condition' => ReturnInspectionCondition::UNOPENED,
            'inspected_by_user_id' => $staff->getKey(),
            'inspected_at' => now(),
        ]);

        $eligibility = app(FullOrderReturnEligibilityService::class);
        $this->assertTrue($eligibility->canExecuteFullRefund($order->fresh()));
    }

    public function test_failed_inspection_never_counts_as_eligible_quantity(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-D19', OrderStatus::DELIVERED);
        $item = $order->items->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $request = ReturnRequest::create([
            'order_id' => $order->getKey(),
            'user_id' => $order->user_id,
            'status' => ReturnRequestStatus::REJECTED,
            'reason' => 'Rejet inspection',
            'delivery_deadline_at' => now()->addDays(7),
            'rejection_reason' => 'DAMAGED',
            'rejected_at' => now(),
        ]);

        ReturnRequestItem::create([
            'return_request_id' => $request->getKey(),
            'order_item_id' => $item->getKey(),
            'quantity' => 2,
        ]);

        ReturnInspection::create([
            'return_request_id' => $request->getKey(),
            'condition' => ReturnInspectionCondition::DAMAGED,
            'inspected_by_user_id' => $staff->getKey(),
            'inspected_at' => now(),
        ]);

        $allocator = app(ReturnQuantityAllocator::class);
        $line = $allocator->aggregatesForOrder($order->fresh())[(int) $item->getKey()];
        $this->assertSame(0, $line['inspected_eligible_qty']);
        $this->assertSame(2, $line['remaining_returnable_qty']);
    }

    public function test_refund_does_not_create_stock_movements(): void
    {
        $before = StockMovement::query()->count();
        $order = $this->createPaidOrderWithCapture('ORD-INV');
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-INV',
                'gateway_payload' => ['proof' => 'ok'],
            ])
            ->assertOk();

        $this->assertSame($before, StockMovement::query()->count());
    }

    public function test_orders_returns_manage_permission_seeded(): void
    {
        $permission = Permission::where('slug', 'orders.returns.manage')->first();
        $this->assertNotNull($permission);
    }

    public function test_general_refund_endpoint_rejects_pre_shipment_cancellation_context(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-GENERAL');
        $token = $this->adminToken();
        $beforeRefunds = Refund::query()->count();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/refunds', [
                'context' => RefundContext::PRE_SHIPMENT_CANCELLATION->value,
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-BYPASS',
                'gateway_payload' => ['proof' => 'bypass-attempt'],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['context']);

        $order->refresh();
        $this->assertSame(OrderStatus::PAID, $order->status);
        $this->assertSame($beforeRefunds, Refund::query()->count());
        $this->assertSame(
            Payment::STATUS_CAPTURED,
            Payment::query()->where('order_id', $order->getKey())->value('status'),
        );
    }

    public function test_pre_shipment_path_rejects_paid_order_when_shipped_at_is_set(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-SHIPPED-AT');
        $order->forceFill(['shipped_at' => now()])->save();
        $token = $this->adminToken();

        $this->assertPreShipmentRefundRejectedWithoutSideEffects(
            $token,
            $order->fresh(),
            'ORDER_ALREADY_SHIPPED',
        );
    }

    public function test_pre_shipment_path_rejects_shipped_order_status(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-SHIPPED-ST', OrderStatus::SHIPPED);
        $order->forceFill(['shipped_at' => null])->save();
        $token = $this->adminToken();

        $this->assertPreShipmentRefundRejectedWithoutSideEffects(
            $token,
            $order->fresh(),
            'PRE_SHIPMENT_CANCELLATION_NOT_ALLOWED',
        );
    }

    public function test_pre_shipment_path_rejects_delivered_order_status(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-DELIVERED', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => now(), 'shipped_at' => null])->save();
        $token = $this->adminToken();

        $this->assertPreShipmentRefundRejectedWithoutSideEffects(
            $token,
            $order->fresh(),
            'PRE_SHIPMENT_CANCELLATION_NOT_ALLOWED',
        );
    }

    public function test_pre_shipment_path_rejects_processing_disallowed_when_not_in_paid_lifecycle(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-PENDING', OrderStatus::PENDING);
        $order->forceFill(['paid_total' => 0, 'paid_at' => null])->save();
        Payment::query()->where('order_id', $order->getKey())->delete();
        $token = $this->adminToken();

        $this->assertPreShipmentRefundRejectedWithoutSideEffects(
            $token,
            $order->fresh(),
            'PRE_SHIPMENT_CANCELLATION_NOT_ALLOWED',
        );
    }

    public function test_pre_shipment_path_allows_processing_without_shipment(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-PROC', OrderStatus::PROCESSING);
        $token = $this->adminToken();

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-PROC',
                'gateway_payload' => ['proof' => 'ok'],
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'succeeded');

        $order->refresh();
        $this->assertSame(OrderStatus::CANCELLED, $order->status);
    }

    public function test_idempotency_key_on_different_order_returns_409(): void
    {
        $orderA = $this->createPaidOrderWithCapture('ORD-IDEM-A');
        $orderB = $this->createPaidOrderWithCapture('ORD-IDEM-B');
        $token = $this->adminToken();
        $key = 'shared-idem-'.Str::uuid();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$orderA->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-A',
                'gateway_payload' => ['proof' => 'a'],
            ])
            ->assertOk();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$orderB->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-B',
                'gateway_payload' => ['proof' => 'b'],
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'IDEMPOTENCY_KEY_ORDER_MISMATCH');

        $this->assertSame(0, Refund::query()->where('order_id', $orderB->getKey())->count());
    }

    public function test_failed_refund_can_be_retried_with_same_idempotency_key(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-IDEM-FAILED-RETRY');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();
        $key = 'idem-failed-retry-'.Str::uuid();

        $failed = Refund::create([
            'payment_id' => $payment->getKey(),
            'order_id' => $order->getKey(),
            'amount' => $order->paid_total,
            'currency' => $order->currency,
            'status' => 'failed',
            'channel' => RefundChannel::MANUAL->value,
            'refund_context' => RefundContext::PRE_SHIPMENT_CANCELLATION->value,
            'idempotency_key' => $key,
            'failure_code' => 'TEST_FAILURE',
            'failure_message' => 'Échec simulé',
            'user_id' => $staff->getKey(),
            'initiated_by_user_id' => $staff->getKey(),
        ]);

        $token = $this->adminToken();

        $response = $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-RETRY',
                'gateway_payload' => ['proof' => 'retry-ok'],
            ])
            ->assertOk();

        $response->assertJsonPath('data.id', $failed->uuid);
        $response->assertJsonPath('data.status', 'succeeded');
        $this->assertSame(1, Refund::query()->where('idempotency_key', $key)->count());

        $this->assertDatabaseHas('return_refund_audit_logs', [
            'action' => 'refund.retry_from_failed',
            'auditable_type' => Refund::class,
            'auditable_id' => $failed->getKey(),
        ]);
    }

    public function test_pending_refund_with_same_idempotency_key_is_returned_without_duplicate_success(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-IDEM-PENDING');
        $payment = Payment::query()->where('order_id', $order->getKey())->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();
        $key = 'idem-pending-'.Str::uuid();

        $pending = Refund::create([
            'payment_id' => $payment->getKey(),
            'order_id' => $order->getKey(),
            'amount' => $order->paid_total,
            'currency' => $order->currency,
            'status' => 'pending',
            'channel' => RefundChannel::MANUAL->value,
            'refund_context' => RefundContext::PRE_SHIPMENT_CANCELLATION->value,
            'idempotency_key' => $key,
            'user_id' => $staff->getKey(),
            'initiated_by_user_id' => $staff->getKey(),
        ]);

        $token = $this->adminToken();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-PEND',
                'gateway_payload' => ['proof' => 'ignored'],
            ])
            ->assertOk()
            ->assertJsonPath('data.id', $pending->uuid)
            ->assertJsonPath('data.status', 'pending');

        $this->assertSame(0, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
        $order->refresh();
        $this->assertSame(OrderStatus::PAID, $order->status);
    }

    public function test_second_refund_with_different_key_after_success_returns_409(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-IDEM-SECOND-KEY');
        $token = $this->adminToken();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', 'first-key-'.Str::uuid())
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-1',
                'gateway_payload' => ['proof' => 'one'],
            ])
            ->assertOk();

        $this->withToken($token)
            ->withHeader('Idempotency-Key', 'second-key-'.Str::uuid())
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-2',
                'gateway_payload' => ['proof' => 'two'],
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'REFUND_ALREADY_SUCCEEDED');

        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_same_order_and_key_after_success_returns_idempotent_outcome_not_422(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-IDEM-AFTER-SUCCESS');
        $token = $this->adminToken();
        $key = 'idem-after-success-'.Str::uuid();

        $first = $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-SAME',
                'gateway_payload' => ['proof' => 'ok'],
            ])
            ->assertOk()
            ->json('data');

        $second = $this->withToken($token)
            ->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-SAME',
                'gateway_payload' => ['proof' => 'ok'],
            ])
            ->assertOk()
            ->json('data');

        $this->assertSame($first['id'], $second['id']);
        $this->assertSame('succeeded', $second['status']);
        $this->assertSame(1, Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count());
    }

    public function test_refund_service_rejects_pre_shipment_without_dedicated_grant(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-C1-SERVICE');
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        try {
            app(\App\Domains\Payments\Services\RefundService::class)->executeFullRefund(
                $order,
                RefundContext::PRE_SHIPMENT_CANCELLATION,
                RefundChannel::MANUAL,
                $staff,
                null,
                'WIRE-DIRECT',
                ['gateway_payload' => ['proof' => 'x']],
            );
            $this->fail('RefundService aurait dû rejeter le contexte pré-expédition sans jeton dédié.');
        } catch (\App\Support\Exceptions\DomainException $e) {
            $this->assertSame('PRE_SHIPMENT_REFUND_REQUIRES_DEDICATED_WORKFLOW', $e->errorCode());
        }
    }

    private function assertPreShipmentRefundRejectedWithoutSideEffects(
        string $token,
        Order $order,
        string $expectedCode,
    ): void {
        $beforeMovements = StockMovement::query()->count();
        $beforeRefunds = Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count();
        $statusBefore = $order->status;
        $paymentStatusBefore = Payment::query()->where('order_id', $order->getKey())->value('status');

        $this->withToken($token)
            ->postJson('/api/v1/admin/orders/'.$order->uuid.'/pre-shipment-refund', [
                'channel' => RefundChannel::MANUAL->value,
                'external_reference' => 'WIRE-FAIL',
                'gateway_payload' => ['proof' => 'must-not-apply'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', $expectedCode);

        $order->refresh();
        $this->assertSame($statusBefore, $order->status);
        $this->assertSame(
            $beforeRefunds,
            Refund::query()->where('order_id', $order->getKey())->where('status', 'succeeded')->count(),
        );
        $this->assertSame(
            $paymentStatusBefore,
            Payment::query()->where('order_id', $order->getKey())->value('status'),
        );
        $this->assertSame($beforeMovements, StockMovement::query()->count());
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

    /**
     * @param  list<string>  $permissionSlugs
     */
    private function managerWithPermissions(array $permissionSlugs): string
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();
        $ids = Permission::whereIn('slug', $permissionSlugs)->pluck('id');
        $managerRole->permissions()->sync($ids);

        $user = User::factory()->create();
        $user->roles()->sync([$managerRole->getKey()]);

        return $user->createToken('phpunit')->plainTextToken;
    }
}