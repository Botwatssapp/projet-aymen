<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Cart\Models\Cart;
use App\Domains\Catalog\Models\Product;
use App\Domains\Inventory\Models\Inventory;
use App\Domains\Orders\Models\Order;
use App\Domains\Promotions\Models\Coupon;
use App\Domains\Users\Models\Address;
use App\Domains\Users\Models\User;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    private function registerUser(string $email, string $first = 'Aymen', string $last = 'Test'): User
    {
        $this->postJson('/api/v1/auth/register', [
            'first_name' => $first,
            'last_name' => $last,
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

    private function seedCartWithProduct(User $user, string $slug = 'huile-argan-bio-pure', int $qty = 1): void
    {
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/cart/items', [
            'product' => $slug,
            'quantity' => $qty,
        ])->assertCreated();
    }

    private function placeOrder(User $user, string $addressUuid, array $extra = [], array $headers = []): \Illuminate\Testing\TestResponse
    {
        $req = $this->actingAs($user, 'sanctum');

        foreach ($headers as $name => $value) {
            $req = $req->withHeader($name, $value);
        }

        return $req->postJson('/api/v1/orders', array_merge([
            'shipping_address_uuid' => $addressUuid,
            'shipping_method' => 'ma-standard',
        ], $extra));
    }

    public function test_guest_cannot_create_order(): void
    {
        $this->postJson('/api/v1/orders', [
            'shipping_address_uuid' => Str::uuid()->toString(),
        ])->assertUnauthorized();
    }

    public function test_authenticated_customer_can_create_order(): void
    {
        $user = $this->registerUser('order-create@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user, 'huile-argan-bio-pure', 2);

        $this->placeOrder($user, $addressUuid)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.status', 'PENDING')
            ->assertJsonStructure(['data' => ['order_number', 'totals', 'items', 'addresses']]);
    }

    public function test_empty_cart_is_rejected(): void
    {
        $user = $this->registerUser('order-empty@example.com');
        $addressUuid = $this->createShippingAddress($user);

        $this->placeOrder($user, $addressUuid)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_order_reflects_database_pricing_and_items(): void
    {
        $user = $this->registerUser('order-totals@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user, 'huile-argan-bio-pure', 2);

        $cartLine = $this->actingAs($user, 'sanctum')->getJson('/api/v1/cart')->json('data.items.0');
        $expectedUnit = (float) $cartLine['unit_price'];

        $response = $this->placeOrder($user, $addressUuid);
        $response->assertCreated();

        $subtotal = (float) $response->json('data.totals.subtotal');
        $this->assertEqualsWithDelta($expectedUnit * 2, $subtotal, 0.01);
        $this->assertSame(2, $response->json('data.items.0.quantity'));
    }

    public function test_client_submitted_totals_are_prohibited(): void
    {
        $user = $this->registerUser('order-prohibit@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user);

        $this->placeOrder($user, $addressUuid, [
            'grand_total' => 1,
            'subtotal' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['grand_total', 'subtotal']);
    }

    public function test_unpublished_product_in_cart_is_rejected(): void
    {
        $user = $this->registerUser('order-unpub@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user);

        Product::query()->where('slug', 'huile-argan-bio-pure')->update(['is_published' => false]);

        $this->placeOrder($user, $addressUuid)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_insufficient_stock_is_rejected(): void
    {
        $user = $this->registerUser('order-stock@example.com');
        $addressUuid = $this->createShippingAddress($user);

        $product = Product::query()->where('slug', 'huile-argan-bio-pure')->with('defaultVariant')->firstOrFail();
        $variant = $product->defaultVariant;

        $inventory = Inventory::query()->where('product_variant_id', $variant->getKey())->first();
        $this->assertNotNull($inventory);
        $inventory->forceFill(['quantity' => 2, 'reserved' => 0])->save();
        $this->seedCartWithProduct($user, 'huile-argan-bio-pure', 1);
        $inventory->forceFill(['quantity' => 0, 'reserved' => 0])->save();

        $this->placeOrder($user, $addressUuid)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_invalid_address_uuid_is_rejected(): void
    {
        $user = $this->registerUser('order-addr-bad@example.com');
        $this->seedCartWithProduct($user);

        $this->placeOrder($user, Str::uuid()->toString())
            ->assertNotFound();
    }

    public function test_another_customers_address_is_rejected(): void
    {
        $userA = $this->registerUser('order-a@example.com');
        $userB = $this->registerUser('order-b@example.com');

        $addressB = $this->createShippingAddress($userB);
        $this->seedCartWithProduct($userA);

        $this->assertSame($userB->getKey(), Address::query()->where('uuid', $addressB)->value('user_id'));

        $this->placeOrder($userA, $addressB)->assertNotFound();
    }

    public function test_invalid_coupon_on_cart_is_rejected_at_checkout(): void
    {
        $user = $this->registerUser('order-coupon@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user, 'huile-argan-bio-pure', 3);

        $cart = Cart::query()->where('user_id', $user->getKey())->firstOrFail();
        $cart->forceFill(['coupon_code' => 'CODE-INEXISTANT'])->save();

        $this->placeOrder($user, $addressUuid)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_expired_coupon_on_cart_is_rejected(): void
    {
        $user = $this->registerUser('order-expired@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user, 'huile-argan-bio-pure', 3);

        Coupon::query()->updateOrCreate(
            ['code' => 'EXPIRED99'],
            [
                'description' => 'expired',
                'type' => Coupon::TYPE_PERCENT,
                'value' => 5,
                'is_active' => true,
                'currency' => 'MAD',
                'starts_at' => now()->subMonth(),
                'ends_at' => now()->subDay(),
            ],
        );

        $cart = Cart::query()->where('user_id', $user->getKey())->firstOrFail();
        $cart->forceFill(['coupon_code' => 'EXPIRED99'])->save();

        $this->placeOrder($user, $addressUuid)
            ->assertStatus(422);
    }

    public function test_customer_lists_only_own_orders(): void
    {
        $userA = $this->registerUser('order-list-a@example.com');
        $userB = $this->registerUser('order-list-b@example.com');

        $this->seedCartWithProduct($userA);
        $this->placeOrder($userA, $this->createShippingAddress($userA))->assertCreated();

        $this->actingAs($userB, 'sanctum')->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($userA, 'sanctum')->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_customer_can_view_own_order_but_not_others(): void
    {
        $userA = $this->registerUser('order-show-a@example.com');
        $userB = $this->registerUser('order-show-b@example.com');

        $this->seedCartWithProduct($userA);
        $created = $this->placeOrder($userA, $this->createShippingAddress($userA))->assertCreated();
        $orderUuid = (string) $created->json('data.id');

        $this->actingAs($userA, 'sanctum')->getJson("/api/v1/orders/{$orderUuid}")
            ->assertOk()
            ->assertJsonPath('data.id', $orderUuid);

        $this->actingAs($userB, 'sanctum')->getJson("/api/v1/orders/{$orderUuid}")
            ->assertNotFound();
    }

    public function test_unauthenticated_order_list_and_show_are_rejected(): void
    {
        $this->getJson('/api/v1/orders')->assertUnauthorized();
        $this->getJson('/api/v1/orders/'.Str::uuid()->toString())->assertUnauthorized();
    }

    public function test_failed_order_does_not_create_records_or_consume_cart(): void
    {
        $user = $this->registerUser('order-fail@example.com');
        $this->seedCartWithProduct($user);

        $beforeOrders = Order::query()->count();

        $this->placeOrder($user, Str::uuid()->toString())->assertNotFound();

        $this->assertSame($beforeOrders, Order::query()->count());

        $cart = Cart::query()
            ->where('user_id', $user->getKey())
            ->where('status', Cart::STATUS_ACTIVE)
            ->first();

        $this->assertNotNull($cart);
    }

    public function test_successful_order_converts_cart_and_reserves_stock(): void
    {
        $user = $this->registerUser('order-success@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user);

        $product = Product::query()->where('slug', 'huile-argan-bio-pure')->with('defaultVariant')->firstOrFail();
        $inventory = Inventory::query()->where('product_variant_id', $product->defaultVariant->getKey())->firstOrFail();
        $reservedBefore = (int) $inventory->reserved;

        $this->placeOrder($user, $addressUuid)->assertCreated();

        $inventory->refresh();
        $this->assertSame($reservedBefore + 1, (int) $inventory->reserved);

        $converted = Cart::query()
            ->where('user_id', $user->getKey())
            ->where('status', Cart::STATUS_CONVERTED)
            ->exists();

        $this->assertTrue($converted);
    }

    public function test_idempotent_requests_do_not_duplicate_orders(): void
    {
        $user = $this->registerUser('order-idem@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user);

        $key = 'test-idem-'.Str::uuid()->toString();

        $first = $this->placeOrder($user, $addressUuid, headers: ['Idempotency-Key' => $key])
            ->assertCreated();

        $second = $this->placeOrder($user, $addressUuid, headers: ['Idempotency-Key' => $key])
            ->assertOk();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertSame(1, Order::query()->where('user_id', $user->getKey())->count());
    }

    public function test_order_items_preserve_historical_name_after_product_change(): void
    {
        $user = $this->registerUser('order-snapshot@example.com');
        $addressUuid = $this->createShippingAddress($user);
        $this->seedCartWithProduct($user);

        $product = Product::query()->where('slug', 'huile-argan-bio-pure')->firstOrFail();
        $originalName = $product->name;

        $created = $this->placeOrder($user, $addressUuid)->assertCreated();
        $orderUuid = (string) $created->json('data.id');

        $product->forceFill(['name' => 'Nom modifié après commande'])->save();

        $show = $this->actingAs($user, 'sanctum')->getJson("/api/v1/orders/{$orderUuid}")->assertOk();

        $this->assertSame($originalName, $show->json('data.items.0.name'));
        $this->assertNotSame('Nom modifié après commande', $show->json('data.items.0.name'));
    }
}