<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Models\Inventory;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Returns\Enums\ReturnInspectionCondition;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Returns\Models\ReturnRestockEvent;
use App\Domains\Users\Models\User;
use Illuminate\Support\Carbon;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

final class ReturnRestockIdempotencyTest extends TestCase
{
    use CreatesPaidOrders;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_first_restock_increases_stock_once_and_second_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-05 12:00:00', 'Africa/Casablanca'));

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $order = $this->createPaidOrderWithCapture('ORD-RESTOCK-1', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => Carbon::parse('2026-06-01', 'Africa/Casablanca')])->save();
        $orderItem = $order->items()->firstOrFail();
        $variant = ProductVariant::query()
            ->where('product_id', $orderItem->product_id)
            ->where('is_default', true)
            ->firstOrFail();
        $orderItem->forceFill(['product_variant_id' => $variant->getKey()])->save();
        $beforeQty = (int) Inventory::query()->where('product_variant_id', $variant->getKey())->value('quantity');

        $returnId = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Produit non conforme à la commande reçue.',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/admin/return-requests/'.$returnId.'/accept', [
            'shipping_method' => 'drop_off',
        ])->assertOk();

        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/admin/return-requests/'.$returnId.'/receive')->assertOk();

        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/admin/return-requests/'.$returnId.'/inspect', [
            'condition' => ReturnInspectionCondition::GOOD->value,
        ])->assertOk();

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/return-requests/'.$returnId.'/restock')
            ->assertOk()
            ->assertJsonPath('data.status', ReturnRequestStatus::RESTOCKED->value);

        $afterQty = (int) Inventory::query()->where('product_variant_id', $variant->getKey())->value('quantity');
        $this->assertSame($beforeQty + (int) $orderItem->quantity, $afterQty);
        $returnPk = (int) ReturnRequest::query()->where('uuid', $returnId)->value('id');
        $this->assertGreaterThanOrEqual(1, ReturnRestockEvent::query()->where('return_request_id', $returnPk)->count());

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/return-requests/'.$returnId.'/restock')
            ->assertStatus(409);

        $this->assertSame($afterQty, (int) Inventory::query()->where('product_variant_id', $variant->getKey())->value('quantity'));
    }

    public function test_damaged_inspection_cannot_be_restocked(): void
    {
        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $order = $this->createPaidOrderWithCapture('ORD-RESTOCK-DMG', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => now()->subDay()])->save();

        $returnId = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Article reçu endommagé pendant le transport.',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/admin/return-requests/'.$returnId.'/accept', [
            'shipping_method' => 'drop_off',
        ])->assertOk();
        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/admin/return-requests/'.$returnId.'/receive')->assertOk();
        $this->actingAs($staff, 'sanctum')->postJson('/api/v1/admin/return-requests/'.$returnId.'/inspect', [
            'condition' => ReturnInspectionCondition::DAMAGED->value,
        ])->assertOk();

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/return-requests/'.$returnId.'/restock')
            ->assertStatus(422);
    }

    public function test_customer_cannot_restock(): void
    {
        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $order = $this->createPaidOrderWithCapture('ORD-RESTOCK-FORB', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => now()->subDay()])->save();

        $returnId = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Retour pour test autorisation restock client.',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/admin/return-requests/'.$returnId.'/restock')
            ->assertForbidden();
    }
}