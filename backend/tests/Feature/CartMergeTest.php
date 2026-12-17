<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Cart\Models\Cart;
use App\Domains\Cart\Models\CartItem;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class CartMergeTest extends TestCase
{
    private function createGuestCartWithProduct(int $quantity = 1): string
    {
        $response = $this->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => $quantity,
        ]);

        $response->assertCreated();

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        return (string) $token;
    }

    private function registerUser(string $email, ?string $guestToken = null): string
    {
        $headers = $guestToken !== null ? ['X-Cart-Token' => $guestToken] : [];

        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Merge',
            'last_name' => 'Test',
            'email' => $email,
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'device_name' => 'phpunit',
        ], $headers);

        $response->assertCreated();

        return (string) $response->json('data.token');
    }

    public function test_guest_cart_assigns_to_user_on_register_without_existing_cart(): void
    {
        $guestToken = $this->createGuestCartWithProduct(2);
        $authToken = $this->registerUser('merge-guest-only@example.com', $guestToken);

        $this->withToken($authToken)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items_count', 2)
            ->assertJsonMissingPath('data.token');

        $this->assertNull(
            Cart::query()->active()->where('session_token', $guestToken)->whereNull('user_id')->first(),
        );
    }

    public function test_login_merges_duplicate_product_lines(): void
    {
        $guestToken = $this->createGuestCartWithProduct(1);

        $firstAuth = $this->registerUser('merge-dup@example.com');

        $this->withToken($firstAuth)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 2,
        ])->assertCreated();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'merge-dup@example.com',
            'password' => 'Secret123',
            'device_name' => 'phpunit',
        ], ['X-Cart-Token' => $guestToken]);

        $login->assertOk();

        $authToken = (string) $login->json('data.token');

        $this->withToken($authToken)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items_count', 3);
    }

    public function test_cart_merge_endpoint_is_idempotent(): void
    {
        $guestToken = $this->createGuestCartWithProduct(1);
        $authToken = $this->registerUser('merge-idempotent@example.com');

        $this->withToken($authToken)
            ->postJson('/api/v1/cart/merge', [], ['X-Cart-Token' => $guestToken])
            ->assertOk()
            ->assertJsonPath('data.items_count', 1);

        $this->withToken($authToken)
            ->postJson('/api/v1/cart/merge', [], ['X-Cart-Token' => $guestToken])
            ->assertOk()
            ->assertJsonPath('data.items_count', 1);
    }

    public function test_cart_merge_requires_authentication(): void
    {
        $this->postJson('/api/v1/cart/merge')->assertUnauthorized();
    }

    public function test_invalid_guest_token_does_not_fail_merge(): void
    {
        $authToken = $this->registerUser('merge-invalid-token@example.com');

        $this->withToken($authToken)
            ->postJson('/api/v1/cart/merge', [], ['X-Cart-Token' => 'invalid-token-not-found'])
            ->assertOk()
            ->assertJsonPath('data.items_count', 0);
    }

    public function test_converted_guest_token_cannot_be_merged_by_another_user(): void
    {
        $guestToken = $this->createGuestCartWithProduct(1);
        $ownerToken = $this->registerUser('merge-owner@example.com', $guestToken);

        $this->withToken($ownerToken)
            ->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items_count', 1);

        $this->assertDatabaseMissing('carts', [
            'session_token' => $guestToken,
            'status' => Cart::STATUS_ACTIVE,
        ]);

        $intruderToken = $this->registerUser('merge-intruder@example.com');

        $this->withToken($intruderToken)
            ->postJson('/api/v1/cart/merge', [], ['X-Cart-Token' => $guestToken])
            ->assertOk();

        $ownerId = User::query()->where('email', 'merge-owner@example.com')->value('id');
        $intruderId = User::query()->where('email', 'merge-intruder@example.com')->value('id');

        $ownerQty = CartItem::query()
            ->whereHas('cart', fn ($q) => $q->where('user_id', $ownerId))
            ->sum('quantity');

        $intruderQty = CartItem::query()
            ->whereHas('cart', fn ($q) => $q->where('user_id', $intruderId))
            ->sum('quantity');

        $this->assertSame(1, (int) $ownerQty);
        $this->assertSame(0, (int) $intruderQty);
    }
}