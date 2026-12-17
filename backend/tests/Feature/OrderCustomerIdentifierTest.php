<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Services\OrderCustomerAccessService;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\TestCase;

final class OrderCustomerIdentifierTest extends TestCase
{
    public function test_customer_can_view_order_by_order_number(): void
    {
        $user = User::where('email', 'client@aurous.test')->firstOrFail();
        $token = $user->createToken('test')->plainTextToken;

        $addressUuid = $this->withToken($token)
            ->postJson('/api/v1/account/addresses', [
                'label' => 'Maison',
                'first_name' => 'Client',
                'last_name' => 'AUROUS',
                'phone' => '+212600000088',
                'line1' => '1 Rue Test',
                'city' => 'Casablanca',
                'country_code' => 'MA',
                'type' => 'shipping',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $created = $this->withToken($token)
            ->postJson('/api/v1/orders', [
                'shipping_address_uuid' => $addressUuid,
                'shipping_method' => 'ma-standard',
            ])
            ->assertCreated()
            ->json('data');

        $orderNumber = $created['order_number'];

        $this->withToken($token)
            ->getJson('/api/v1/orders/'.$orderNumber)
            ->assertOk()
            ->assertJsonPath('data.id', $created['id']);
    }

    public function test_customer_cannot_view_another_customers_order_by_number(): void
    {
        $owner = User::where('email', 'client@aurous.test')->firstOrFail();

        $ownerToken = $owner->createToken('owner')->plainTextToken;

        $register = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Other',
            'last_name' => 'Customer',
            'email' => 'intruder-'.uniqid('', true).'@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertCreated();

        $addressUuid = $this->withToken($ownerToken)
            ->postJson('/api/v1/account/addresses', [
                'label' => 'Maison',
                'first_name' => 'Client',
                'last_name' => 'AUROUS',
                'phone' => '+212600000087',
                'line1' => '2 Rue Test',
                'city' => 'Casablanca',
                'country_code' => 'MA',
                'type' => 'shipping',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->withToken($ownerToken)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $orderNumber = $this->withToken($ownerToken)
            ->postJson('/api/v1/orders', [
                'shipping_address_uuid' => $addressUuid,
                'shipping_method' => 'ma-standard',
            ])
            ->assertCreated()
            ->json('data.order_number');

        $this->assertNotEmpty($orderNumber);

        $intruder = User::query()
            ->where('email', $register->json('data.user.email'))
            ->firstOrFail();

        try {
            app(OrderCustomerAccessService::class)->forCustomer($intruder, $orderNumber);
            $this->fail('Un client ne doit pas accéder à la commande d’un autre.');
        } catch (ModelNotFoundException) {
            $this->assertTrue(true);
        }

        $this->actingAs($intruder, 'sanctum')
            ->getJson('/api/v1/orders/'.rawurlencode($orderNumber))
            ->assertNotFound();
    }
}