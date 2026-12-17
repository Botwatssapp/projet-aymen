<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Users\Models\User;
use Tests\TestCase;

final class OnlinePaymentLaunchGateTest extends TestCase
{
    public function test_payment_methods_empty_when_online_checkout_disabled(): void
    {
        config(['payments.online_checkout_enabled' => false]);

        $this->getJson('/api/v1/payments/methods')
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_initiate_payment_rejected_when_online_checkout_disabled(): void
    {
        config(['payments.online_checkout_enabled' => false]);

        $user = User::where('email', 'client@aurous.test')->firstOrFail();

        $addressUuid = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/account/addresses', [
                'label' => 'Maison',
                'first_name' => 'Client',
                'last_name' => 'AUROUS',
                'phone' => '+212600000099',
                'line1' => '12 Rue Atlas',
                'city' => 'Casablanca',
                'country_code' => 'MA',
                'type' => 'shipping',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $orderUuid = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders', [
                'shipping_address_uuid' => $addressUuid,
                'shipping_method' => 'ma-standard',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders/'.$orderUuid.'/pay', ['method' => 'stripe-card'])
            ->assertStatus(503)
            ->assertJsonPath('code', 'ONLINE_PAYMENT_DISABLED');
    }
}