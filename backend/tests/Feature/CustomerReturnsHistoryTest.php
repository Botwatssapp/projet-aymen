<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Users\Models\User;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

final class CustomerReturnsHistoryTest extends TestCase
{
    use CreatesPaidOrders;

    public function test_customer_lists_and_views_own_returns_only(): void
    {
        $order = $this->createPaidOrderWithCapture('ORD-CUST-HIST', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => now()->subDay()])->save();

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $token = $customer->createToken('cust')->plainTextToken;

        $created = $this->withToken($token)
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Commande reçue avec emballage ouvert sans mon accord.',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)
            ->getJson('/api/v1/account/return-requests')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created);

        $this->withToken($token)
            ->getJson('/api/v1/account/return-requests/'.$created)
            ->assertOk()
            ->assertJsonPath('data.return.id', $created);

        $other = User::factory()->create();

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/account/return-requests/'.$created)
            ->assertNotFound();
    }

    public function test_customer_can_cancel_pending_request(): void
    {
        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $order = $this->createPaidOrderWithCapture('ORD-CANCEL-HIST', OrderStatus::DELIVERED);
        $order->forceFill(['delivered_at' => now()->subDay(), 'user_id' => $customer->getKey()])->save();

        $request = ReturnRequest::query()->create([
            'order_id' => $order->getKey(),
            'user_id' => $customer->getKey(),
            'status' => ReturnRequestStatus::PENDING,
            'reason' => 'Test annulation client historique retours.',
            'delivery_deadline_at' => now()->addDays(5),
        ]);

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/v1/account/return-requests/'.$request->uuid.'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', 'CANCELLED');
    }
}