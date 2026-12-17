<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Contrôle d'accès client sur /api/v1/orders (liste, détail, annulation).
 * Base SQLite :memory: — n'écrit pas sur la base MySQL de développement.
 */
class OrderCustomerAuthorizationTest extends TestCase
{
    private function registerUser(string $email): User
    {
        $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Auth',
            'last_name' => 'Test',
            'email' => $email,
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ])->assertCreated();

        return User::query()->where('email', $email)->firstOrFail();
    }

    private function createShippingAddress(User $user): string
    {
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/account/addresses', [
            'label' => 'Maison',
            'first_name' => 'Client',
            'last_name' => 'AUROUS',
            'phone' => '+212600000001',
            'line1' => '10 Avenue Mohammed V',
            'city' => 'Agadir',
            'country_code' => 'MA',
            'type' => 'shipping',
        ])->assertCreated();

        return (string) $response->json('data.id');
    }

    private function seedCart(User $user): void
    {
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();
    }

    private function placeOrder(User $user, string $addressUuid): string
    {
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders', [
            'shipping_address_uuid' => $addressUuid,
            'shipping_method' => 'ma-standard',
        ])->assertCreated();

        return (string) $response->json('data.id');
    }

    public function test_guest_cannot_list_cancel_or_view_orders(): void
    {
        $uuid = Str::uuid()->toString();

        $this->getJson('/api/v1/orders')->assertUnauthorized();
        $this->getJson("/api/v1/orders/{$uuid}")->assertUnauthorized();
        $this->postJson("/api/v1/orders/{$uuid}/cancel")->assertUnauthorized();
        $this->postJson('/api/v1/orders', [
            'shipping_address_uuid' => $uuid,
        ])->assertUnauthorized();
    }

    public function test_intruder_cannot_view_cancel_or_list_another_customers_order(): void
    {
        $owner = $this->registerUser('order-auth-owner@example.com');
        $intruder = $this->registerUser('order-auth-intruder@example.com');

        $this->seedCart($owner);
        $orderUuid = $this->placeOrder($owner, $this->createShippingAddress($owner));

        $this->actingAs($intruder, 'sanctum')->getJson("/api/v1/orders/{$orderUuid}")
            ->assertNotFound();

        $this->actingAs($intruder, 'sanctum')->postJson("/api/v1/orders/{$orderUuid}/cancel")
            ->assertNotFound();

        $this->actingAs($intruder, 'sanctum')->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 0)
            ->assertJsonCount(0, 'data');

        $order = Order::query()->where('uuid', $orderUuid)->firstOrFail();
        $this->assertSame(OrderStatus::PENDING, $order->status);
    }

    public function test_owner_can_view_and_list_own_order(): void
    {
        $owner = $this->registerUser('order-auth-owner-ok@example.com');
        $this->seedCart($owner);
        $orderUuid = $this->placeOrder($owner, $this->createShippingAddress($owner));

        $this->actingAs($owner, 'sanctum')->getJson("/api/v1/orders/{$orderUuid}")
            ->assertOk()
            ->assertJsonPath('data.id', $orderUuid);

        $this->actingAs($owner, 'sanctum')->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_admin_cannot_access_other_customers_order_via_customer_endpoint(): void
    {
        $owner = $this->registerUser('order-auth-victim@example.com');
        $this->seedCart($owner);
        $orderUuid = $this->placeOrder($owner, $this->createShippingAddress($owner));

        $admin = User::query()->where('email', 'admin@aurous.test')->firstOrFail();

        // API client : même isolation user_id que pour un client (forUser), malgré le rôle admin.
        $this->actingAs($admin, 'sanctum')->getJson("/api/v1/orders/{$orderUuid}")
            ->assertNotFound();

        $this->actingAs($admin, 'sanctum')->postJson("/api/v1/orders/{$orderUuid}/cancel")
            ->assertNotFound();
    }
}