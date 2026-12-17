<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Users\Models\User;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

final class AdminReturnsDashboardTest extends TestCase
{
    use CreatesPaidOrders;

    public function test_stats_and_filters_require_returns_manage_permission(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-ADM-RET-1', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => now()->subDay()])->save();

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $customerToken = $customer->createToken('c')->plainTextToken;

        $returnId = $this->withToken($customerToken)
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Produit différent de la description sur le site.',
            ])
            ->assertCreated()
            ->json('data.id');

        $intruder = User::factory()->create();
        $intruderToken = $intruder->createToken('x')->plainTextToken;

        $this->withToken($intruderToken)
            ->getJson('/api/v1/admin/return-requests/stats')
            ->assertForbidden();

        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/admin/return-requests/stats')
            ->assertOk()
            ->assertJsonStructure(['data' => ['by_status', 'total']]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/admin/return-requests?status='.ReturnRequestStatus::PENDING->value)
            ->assertOk()
            ->assertJsonPath('data.0.id', $returnId);
    }
}