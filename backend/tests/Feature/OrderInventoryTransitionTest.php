<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\Inventory;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Services\AdminOrderTransitionService;
use App\Domains\Orders\Services\OrderService;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class OrderInventoryTransitionTest extends TestCase
{
    private function registerAndToken(string $email): string
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Inv',
            'last_name' => 'Test',
            'email' => $email,
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'device_name' => 'phpunit-inv',
        ])->assertCreated();

        return (string) $response->json('data.token');
    }

    private function createAddress(string $token): string
    {
        $response = $this->withToken($token)->postJson('/api/v1/account/addresses', [
            'label' => 'Maison',
            'first_name' => 'Client',
            'last_name' => 'AUROUS',
            'phone' => '+212600000001',
            'line1' => '10 Avenue Mohammed V',
            'city' => 'Agadir',
            'country_code' => 'MA',
            'type' => 'shipping',
            'is_default' => true,
        ])->assertCreated();

        return (string) $response->json('data.id');
    }

    private function placeOrder(string $token, string $addressUuid): Order
    {
        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $created = $this->withToken($token)->postJson('/api/v1/orders', [
            'shipping_address_uuid' => $addressUuid,
            'shipping_method' => 'ma-standard',
        ])->assertCreated();

        $uuid = (string) $created->json('data.id');

        return Order::query()->where('uuid', $uuid)->with('items.variant')->firstOrFail();
    }

    private function transitionOrderViaAdminService(Order $order, OrderStatus $target, User $actor, ?string $comment = null): Order
    {
        return app(AdminOrderTransitionService::class)->transition($order, $target, $comment, $actor);
    }

    private function inventoryForDefaultProduct(): Inventory
    {
        $product = Product::query()->where('slug', 'huile-argan-bio-pure')->with('defaultVariant')->firstOrFail();

        return Inventory::query()->where('product_variant_id', $product->defaultVariant->getKey())->firstOrFail();
    }

    private function releaseCountForOrder(Order $order): int
    {
        return StockMovement::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->getKey())
            ->where('type', StockMovement::TYPE_RELEASE)
            ->count();
    }

    private function reservationCountForOrder(Order $order): int
    {
        return StockMovement::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->getKey())
            ->where('type', StockMovement::TYPE_RESERVATION)
            ->count();
    }

    private function outCountForOrder(Order $order): int
    {
        return StockMovement::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->getKey())
            ->where('type', StockMovement::TYPE_OUT)
            ->count();
    }

    private function markOrderPaid(Order $order): Order
    {
        return app(OrderService::class)->transitionTo($order->fresh(['items.variant']), OrderStatus::PAID, 'Test payée.');
    }

    public function test_payment_failed_does_not_release_inventory(): void
    {
        $token = $this->registerAndToken('inv-fail@example.com');
        $address = $this->createAddress($token);
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $order = $this->placeOrder($token, $address);
        $inventory->refresh();
        $this->assertSame($reservedBefore + 1, (int) $inventory->reserved);

        $manager = User::factory()->create();
        $this->transitionOrderViaAdminService($order, OrderStatus::PAYMENT_FAILED, $manager);
        $order->refresh();

        $inventory->refresh();
        $this->assertSame($reservedBefore + 1, (int) $inventory->reserved);
        $this->assertSame(0, $this->releaseCountForOrder($order));
    }

    public function test_payment_failed_to_payment_pending_does_not_add_reservation(): void
    {
        $token = $this->registerAndToken('inv-retry@example.com');
        $address = $this->createAddress($token);
        $order = $this->placeOrder($token, $address);

        $manager = User::factory()->create();
        $this->transitionOrderViaAdminService($order, OrderStatus::PAYMENT_FAILED, $manager);
        $order->refresh();

        $reservationsAfterFail = $this->reservationCountForOrder($order);

        $this->transitionOrderViaAdminService($order, OrderStatus::PAYMENT_PENDING, $manager);
        $order->refresh();

        $this->assertSame($reservationsAfterFail, $this->reservationCountForOrder($order));
        $this->assertSame(0, $this->releaseCountForOrder($order));
    }

    public function test_payment_failed_to_cancelled_creates_single_release(): void
    {
        $token = $this->registerAndToken('inv-fc@example.com');
        $address = $this->createAddress($token);
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $order = $this->placeOrder($token, $address);
        $manager = User::factory()->create();
        $this->transitionOrderViaAdminService($order, OrderStatus::PAYMENT_FAILED, $manager);
        $order->refresh();

        $this->transitionOrderViaAdminService($order, OrderStatus::CANCELLED, $manager, 'Annulation');
        $order->refresh();

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(1, $this->releaseCountForOrder($order));

        $release = StockMovement::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->getKey())
            ->where('type', StockMovement::TYPE_RELEASE)
            ->firstOrFail();
        $this->assertSame(1, $release->quantity);
    }

    public function test_duplicate_release_for_same_order_is_noop(): void
    {
        $token = $this->registerAndToken('inv-dup@example.com');
        $address = $this->createAddress($token);
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $order = $this->placeOrder($token, $address);
        $variant = $order->items->firstOrFail()->variant;
        $this->assertNotNull($variant);

        app(OrderService::class)->cancel($order, 'Une fois');

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(1, $this->releaseCountForOrder($order));

        $delta = app(InventoryService::class)->releaseForOrderReference(
            $variant,
            $order->items->firstOrFail()->quantity,
            Order::class,
            $order->getKey(),
        );

        $this->assertSame(0, $delta);
        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(1, $this->releaseCountForOrder($order));
    }

    public function test_double_release_on_order_a_does_not_affect_order_b(): void
    {
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $tokenA = $this->registerAndToken('inv-a@example.com');
        $tokenB = $this->registerAndToken('inv-b@example.com');
        $addressA = $this->createAddress($tokenA);
        $addressB = $this->createAddress($tokenB);

        $orderA = $this->placeOrder($tokenA, $addressA);
        $orderB = $this->placeOrder($tokenB, $addressB);

        $inventory->refresh();
        $this->assertSame($reservedBefore + 2, (int) $inventory->reserved);

        $variant = $orderA->items->firstOrFail()->variant;
        $this->assertNotNull($variant);
        $inventoryService = app(InventoryService::class);

        $inventoryService->releaseForOrderReference(
            $variant,
            1,
            Order::class,
            $orderA->getKey(),
        );

        $inventory->refresh();
        $this->assertSame($reservedBefore + 1, (int) $inventory->reserved);

        $inventoryService->releaseForOrderReference(
            $variant,
            1,
            Order::class,
            $orderA->getKey(),
        );

        $inventory->refresh();
        $this->assertSame($reservedBefore + 1, (int) $inventory->reserved);

        $outstandingB = $inventoryService->reservedOutstandingForOrderVariant(
            $orderB->getKey(),
            $variant->getKey(),
            Order::class,
        );
        $this->assertSame(1, $outstandingB);
    }

    public function test_two_independent_cancels_on_same_product(): void
    {
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $tokenA = $this->registerAndToken('inv-ca@example.com');
        $tokenB = $this->registerAndToken('inv-cb@example.com');
        $orderA = $this->placeOrder($tokenA, $this->createAddress($tokenA));
        $orderB = $this->placeOrder($tokenB, $this->createAddress($tokenB));

        app(OrderService::class)->cancel($orderA);
        app(OrderService::class)->cancel($orderB);

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(1, $this->releaseCountForOrder($orderA));
        $this->assertSame(1, $this->releaseCountForOrder($orderB));
    }

    public function test_repeat_cancel_does_not_duplicate_movements(): void
    {
        $token = $this->registerAndToken('inv-rc@example.com');
        $order = $this->placeOrder($token, $this->createAddress($token));

        $this->withToken($token)->postJson('/api/v1/orders/'.$order->uuid.'/cancel', [
            'reason' => 'Test',
        ])->assertOk();

        $this->assertSame(1, $this->releaseCountForOrder($order->fresh()));

        $this->withToken($token)->postJson('/api/v1/orders/'.$order->uuid.'/cancel', [
            'reason' => 'Test bis',
        ])->assertStatus(403);

        $this->assertSame(1, $this->releaseCountForOrder($order->fresh()));
    }

    public function test_invalid_transition_rolls_back_inventory_side_effects(): void
    {
        $token = $this->registerAndToken('inv-rollback@example.com');
        $order = $this->placeOrder($token, $this->createAddress($token));
        $inventory = $this->inventoryForDefaultProduct();
        $reservedAfterOrder = (int) $inventory->fresh()->reserved;

        $manager = User::factory()->create();
        try {
            app(AdminOrderTransitionService::class)->transition(
                $order,
                OrderStatus::PAID,
                null,
                $manager,
            );
            $this->fail('Expected transition to PAID to be rejected.');
        } catch (\App\Support\Exceptions\DomainException $e) {
            $this->assertSame('INVALID_STATUS_TRANSITION', $e->errorCode());
        }

        $inventory->refresh();
        $this->assertSame($reservedAfterOrder, (int) $inventory->reserved);
        $this->assertSame(0, $this->releaseCountForOrder($order));
    }

    public function test_t1_pending_paid_cancelled_does_not_release_nor_extra_reserved_decrement(): void
    {
        $token = $this->registerAndToken('inv-t1@example.com');
        $inventory = $this->inventoryForDefaultProduct();
        $quantityBefore = (int) $inventory->quantity;
        $reservedBefore = (int) $inventory->reserved;

        $order = $this->placeOrder($token, $this->createAddress($token));
        $order = $this->markOrderPaid($order);

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame($quantityBefore - 1, (int) $inventory->quantity);
        $this->assertSame(1, $this->outCountForOrder($order));
        $this->assertSame(0, $this->releaseCountForOrder($order));

        $releasesBeforeCancel = $this->releaseCountForOrder($order);

        app(OrderService::class)->transitionTo($order->fresh(), OrderStatus::CANCELLED, 'Annulation post-paiement test.');

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame($quantityBefore - 1, (int) $inventory->quantity);
        $this->assertSame($releasesBeforeCancel, $this->releaseCountForOrder($order->fresh()));
    }

    public function test_t2_api_cancel_after_paid_does_not_release_inventory(): void
    {
        $token = $this->registerAndToken('inv-t2@example.com');
        $address = $this->createAddress($token);
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $created = $this->withToken($token)->postJson('/api/v1/orders', [
            'shipping_address_uuid' => $address,
            'shipping_method' => 'ma-standard',
        ])->assertCreated();

        $orderUuid = (string) $created->json('data.id');
        $order = Order::query()->where('uuid', $orderUuid)->with('items.variant')->firstOrFail();
        $this->markOrderPaid($order);

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);

        $this->withToken($token)->postJson("/api/v1/orders/{$orderUuid}/cancel", [
            'reason' => 'Test post-PAID',
        ])->assertOk();

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(0, $this->releaseCountForOrder($order->fresh()));
        $this->assertSame(OrderStatus::CANCELLED, $order->fresh()->status);
    }

    public function test_t3_direct_release_after_commit_returns_zero_delta(): void
    {
        $token = $this->registerAndToken('inv-t3@example.com');
        $order = $this->placeOrder($token, $this->createAddress($token));
        $variant = $order->items->firstOrFail()->variant;
        $this->assertNotNull($variant);

        $inventory = $this->inventoryForDefaultProduct();

        $this->markOrderPaid($order->fresh());

        $inventory->refresh();
        $reservedAfterPaid = (int) $inventory->reserved;

        $delta = app(InventoryService::class)->releaseForOrderReference(
            $variant,
            $order->items->firstOrFail()->quantity,
            Order::class,
            $order->getKey(),
        );

        $this->assertSame(0, $delta);
        $inventory->refresh();
        $this->assertSame($reservedAfterPaid, (int) $inventory->reserved);
        $this->assertSame(0, $this->releaseCountForOrder($order->fresh()));
    }

    public function test_t4_reservation_and_out_without_release_yields_zero_outstanding(): void
    {
        $token = $this->registerAndToken('inv-t4@example.com');
        $order = $this->placeOrder($token, $this->createAddress($token));
        $variant = $order->items->firstOrFail()->variant;
        $this->assertNotNull($variant);

        $this->markOrderPaid($order->fresh());

        $outstanding = app(InventoryService::class)->reservedOutstandingForOrderVariant(
            $order->getKey(),
            $variant->getKey(),
            Order::class,
        );

        $this->assertSame(0, $outstanding);
    }

    public function test_t5_paid_to_refunded_does_not_add_inventory_movements(): void
    {
        $token = $this->registerAndToken('inv-t5@example.com');
        $order = $this->placeOrder($token, $this->createAddress($token));
        $order = $this->markOrderPaid($order);

        $releaseCount = $this->releaseCountForOrder($order);
        $outCount = $this->outCountForOrder($order);
        $reservationCount = $this->reservationCountForOrder($order);

        try {
            app(OrderService::class)->transitionTo($order->fresh(), OrderStatus::REFUNDED, 'Remboursement test.');
            $this->fail('REFUNDED doit passer par RefundService.');
        } catch (\App\Support\Exceptions\DomainException $e) {
            $this->assertSame('REFUND_TRANSITION_FORBIDDEN', $e->errorCode());
        }

        $order->refresh();
        $this->assertSame(OrderStatus::PAID, $order->status);
        $this->assertSame($releaseCount, $this->releaseCountForOrder($order));
        $this->assertSame($outCount, $this->outCountForOrder($order));
        $this->assertSame($reservationCount, $this->reservationCountForOrder($order));
    }

    public function test_t6_two_order_lines_same_variant_unpaid_cancel_releases_full_quota(): void
    {
        $token = $this->registerAndToken('inv-t6@example.com');
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $order = $this->placeOrder($token, $this->createAddress($token));
        $firstItem = $order->items->firstOrFail();
        $variant = $firstItem->variant;
        $this->assertNotNull($variant);

        OrderItem::create([
            'order_id' => $order->getKey(),
            'product_id' => $firstItem->product_id,
            'product_variant_id' => $firstItem->product_variant_id,
            'name' => $firstItem->name,
            'sku' => $firstItem->sku,
            'variant_label' => $firstItem->variant_label,
            'unit_price' => $firstItem->unit_price,
            'quantity' => 1,
            'discount_total' => 0,
            'tax_total' => 0,
            'line_total' => $firstItem->unit_price,
            'options' => $firstItem->options,
        ]);

        app(InventoryService::class)->reserve($variant, 1, Order::class, $order->getKey());

        $inventory->refresh();
        $this->assertSame($reservedBefore + 2, (int) $inventory->reserved);

        app(OrderService::class)->cancel($order->fresh(['items.variant']));

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);

        $releasedQty = (int) StockMovement::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->getKey())
            ->where('type', StockMovement::TYPE_RELEASE)
            ->sum('quantity');

        $this->assertSame(2, $releasedQty);
    }

    public function test_t7_two_orders_same_variant_independent_cancels(): void
    {
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $tokenA = $this->registerAndToken('inv-t7a@example.com');
        $tokenB = $this->registerAndToken('inv-t7b@example.com');
        $orderA = $this->placeOrder($tokenA, $this->createAddress($tokenA));
        $orderB = $this->placeOrder($tokenB, $this->createAddress($tokenB));

        app(OrderService::class)->cancel($orderA);
        app(OrderService::class)->cancel($orderB);

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(1, $this->releaseCountForOrder($orderA->fresh()));
        $this->assertSame(1, $this->releaseCountForOrder($orderB->fresh()));
    }

    public function test_t8_sequential_direct_release_for_order_reference_is_idempotent(): void
    {
        $token = $this->registerAndToken('inv-t8@example.com');
        $inventory = $this->inventoryForDefaultProduct();
        $reservedBefore = (int) $inventory->reserved;

        $order = $this->placeOrder($token, $this->createAddress($token));
        $variant = $order->items->firstOrFail()->variant;
        $this->assertNotNull($variant);

        $inventoryService = app(InventoryService::class);

        $first = $inventoryService->releaseForOrderReference(
            $variant,
            1,
            Order::class,
            $order->getKey(),
        );
        $second = $inventoryService->releaseForOrderReference(
            $variant,
            1,
            Order::class,
            $order->getKey(),
        );

        $this->assertSame(1, $first);
        $this->assertSame(0, $second);
        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);
        $this->assertSame(1, $this->releaseCountForOrder($order));
    }
}