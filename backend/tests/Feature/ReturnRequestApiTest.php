<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Returns\Enums\ReturnRequestStatus;
use App\Domains\Users\Models\User;
use Illuminate\Support\Carbon;
use Tests\Support\CreatesPaidOrders;
use Tests\TestCase;

final class ReturnRequestApiTest extends TestCase
{
    use CreatesPaidOrders;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_customer_creates_and_cancels_full_order_return(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-05 10:00:00', 'Africa/Casablanca'));

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $token = $customer->createToken('test')->plainTextToken;

        $order = $this->createPaidOrderWithCapture('ORD-RET-API-1', OrderStatus::DELIVERED);
        $order->forceFill([
            'delivered_at' => Carbon::parse('2026-06-03 09:00:00', 'Africa/Casablanca'),
        ])->save();

        $created = $this->withToken($token)
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Produit non conforme à mes attentes après essai en boutique.',
                'shipping_method' => 'courier_pickup',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame('PENDING', $created['status']);

        $this->withToken($token)
            ->postJson('/api/v1/account/return-requests/'.$created['id'].'/cancel')
            ->assertOk()
            ->assertJsonPath('data.status', ReturnRequestStatus::CANCELLED->value);
    }

    public function test_staff_accepts_return_request(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-05 10:00:00', 'Africa/Casablanca'));

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $customerToken = $customer->createToken('customer')->plainTextToken;

        $order = $this->createPaidOrderWithCapture('ORD-RET-API-2', OrderStatus::DELIVERED);
        $order->forceFill([
            'delivered_at' => Carbon::parse('2026-06-03 09:00:00', 'Africa/Casablanca'),
        ])->save();

        $returnId = $this->withToken($customerToken)
            ->postJson('/api/v1/orders/'.$order->uuid.'/return-requests', [
                'reason' => 'Article endommagé à la réception, emballage intact.',
            ])
            ->assertCreated()
            ->json('data.id');

        $staff = User::where('email', 'admin@aurous.test')->firstOrFail();

        $this->actingAs($staff, 'sanctum')
            ->postJson('/api/v1/admin/return-requests/'.$returnId.'/accept', [
                'shipping_method' => 'drop_off',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', ReturnRequestStatus::ACCEPTED->value);
    }
}