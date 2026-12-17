<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Users\Models\User;
use Tests\TestCase;

final class AdminInventoryOverviewTest extends TestCase
{
    public function test_inventory_list_and_adjust_requires_permissions(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/v1/admin/inventory')
            ->assertForbidden();
    }

    public function test_admin_can_list_inventory_and_adjust_with_audit_movement(): void
    {
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $created = $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'name' => 'Stock adjust SKU test',
                'price' => 50,
                'is_published' => false,
            ])
            ->assertCreated()
            ->json('data');

        $detail = $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/admin/products/'.$created['id'])
            ->assertOk()
            ->json('data');

        $variantUuid = $detail['variants'][0]['id'];

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/admin/inventory?q=Stock+adjust')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/product-variants/'.$variantUuid.'/inventory/adjust', [
                'delta' => 10,
                'reason' => 'Réception fournisseur test',
            ])
            ->assertOk();

        $variant = ProductVariant::query()->where('uuid', $variantUuid)->firstOrFail();

        $this->assertTrue(
            StockMovement::query()
                ->where('product_variant_id', $variant->getKey())
                ->where('quantity', 10)
                ->exists(),
        );

        $this->assertSame(10, (int) $variant->fresh('inventory')->inventory?->quantity);
    }

    public function test_adjust_rejects_negative_resulting_quantity(): void
    {
        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $created = $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/products', [
                'name' => 'Neg stock guard',
                'price' => 10,
            ])
            ->assertCreated()
            ->json('data');

        $variantUuid = $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/admin/products/'.$created['id'])
            ->json('data.variants.0.id');

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/product-variants/'.$variantUuid.'/inventory/adjust', [
                'delta' => -9999,
                'reason' => 'Test garde stock négatif',
            ])
            ->assertStatus(422);
    }
}