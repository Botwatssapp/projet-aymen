<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Inventory\Models\Inventory;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Catalog\Models\Product;
use App\Domains\Users\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Chaîne d’intégration HTTP (kernel Laravel) couvrant devis livraison, commande,
 * pagination, annulation et persistance token — complète OrderApiTest pour la phase 3.3.
 */
class E2ePurchaseFlowApiTest extends TestCase
{
    private function registerAndToken(string $email): string
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'E2E',
            'last_name' => 'Flow',
            'email' => $email,
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
            'device_name' => 'phpunit-e2e',
        ])->assertCreated();

        return (string) $response->json('data.token');
    }

    private function createAddress(string $token): string
    {
        $response = $this->withToken($token)->postJson('/api/v1/account/addresses', [
            'label' => 'Maison',
            'first_name' => 'Client',
            'last_name' => 'AUROUS',
            'phone' => '+212600000001',
            'line1' => '10 Avenue Mohammed V',
            'city' => 'Agadir',
            'country_code' => 'MA',
            'type' => 'shipping',
            'is_default' => true,
        ])->assertCreated();

        return (string) $response->json('data.id');
    }

    public function test_bearer_token_persists_across_requests_like_browser_refresh(): void
    {
        $token = $this->registerAndToken('e2e-auth-persist@example.com');

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->withToken($token)->getJson('/api/v1/account/addresses')->assertOk();
        $this->withToken($token)->getJson('/api/v1/cart')->assertOk();
    }

    public function test_shipping_quote_uses_cart_totals_and_returns_cost_options(): void
    {
        $token = $this->registerAndToken('e2e-shipping@example.com');

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 2,
        ])->assertCreated();

        $cart = $this->withToken($token)->getJson('/api/v1/cart')->json('data');
        $subtotal = (float) ($cart['totals']['subtotal'] ?? 0);

        $quote = $this->withToken($token)->getJson('/api/v1/shipping/quote?country=MA')->assertOk();

        $quote->assertJsonPath('success', true);
        $this->assertEqualsWithDelta($subtotal, (float) $quote->json('data.cart_total'), 0.01);
        $options = $quote->json('data.options');
        $this->assertNotEmpty($options);
        $this->assertArrayHasKey('cost', $options[0]);
        $codes = array_column($options, 'code');
        $this->assertContains('ma-standard', $codes);
    }

    public function test_unsupported_country_returns_empty_options_without_client_invention(): void
    {
        $token = $this->registerAndToken('e2e-shipping-xx@example.com');
        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $this->withToken($token)->getJson('/api/v1/shipping/quote?country=XX')
            ->assertOk()
            ->assertJsonPath('data.options', []);
    }

    public function test_full_purchase_then_cancel_releases_reserved_stock(): void
    {
        $token = $this->registerAndToken('e2e-cancel@example.com');
        $addressUuid = $this->createAddress($token);

        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $product = Product::query()->where('slug', 'huile-argan-bio-pure')->with('defaultVariant')->firstOrFail();
        $inventory = Inventory::query()->where('product_variant_id', $product->defaultVariant->getKey())->firstOrFail();
        $reservedBefore = (int) $inventory->reserved;

        $created = $this->withToken($token)->postJson('/api/v1/orders', [
            'shipping_address_uuid' => $addressUuid,
            'shipping_method' => 'ma-standard',
        ])->assertCreated();

        $orderUuid = (string) $created->json('data.id');
        $inventory->refresh();
        $this->assertSame($reservedBefore + 1, (int) $inventory->reserved);

        $this->withToken($token)->postJson("/api/v1/orders/{$orderUuid}/cancel", [
            'reason' => 'Changement d\'avis',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::CANCELLED->value);

        $inventory->refresh();
        $this->assertSame($reservedBefore, (int) $inventory->reserved);

        $order = Order::query()->where('uuid', $orderUuid)->firstOrFail();
        $this->assertNotNull($order->cancelled_at);
    }

    public function test_non_cancellable_order_returns_forbidden_on_cancel(): void
    {
        $token = $this->registerAndToken('e2e-nocancel@example.com');
        $addressUuid = $this->createAddress($token);
        $this->withToken($token)->postJson('/api/v1/cart/items', [
            'product' => 'huile-argan-bio-pure',
            'quantity' => 1,
        ])->assertCreated();

        $created = $this->withToken($token)->postJson('/api/v1/orders', [
            'shipping_address_uuid' => $addressUuid,
            'shipping_method' => 'ma-standard',
        ])->assertCreated();

        $orderUuid = (string) $created->json('data.id');
        Order::query()->where('uuid', $orderUuid)->update(['status' => OrderStatus::SHIPPED]);

        $this->withToken($token)->postJson("/api/v1/orders/{$orderUuid}/cancel")
            ->assertForbidden();
    }

    public function test_order_list_supports_pagination_meta(): void
    {
        $token = $this->registerAndToken('e2e-pages@example.com');
        $addressUuid = $this->createAddress($token);

        for ($i = 0; $i < 2; $i++) {
            $this->withToken($token)->postJson('/api/v1/cart/items', [
                'product' => 'huile-argan-bio-pure',
                'quantity' => 1,
            ])->assertCreated();

            $this->withToken($token)->postJson('/api/v1/orders', [
                'shipping_address_uuid' => $addressUuid,
                'shipping_method' => 'ma-standard',
            ])->assertCreated();
        }

        $page = $this->withToken($token)->getJson('/api/v1/orders?per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, $page->json('meta.per_page'));
        $this->assertGreaterThanOrEqual(2, (int) $page->json('meta.total'));
        $this->assertCount(1, $page->json('data'));
    }

    public function test_logout_invalidates_subsequent_protected_calls_with_same_token(): void
    {
        $token = $this->registerAndToken('e2e-logout@example.com');

        $user = User::query()->where('email', 'e2e-logout@example.com')->firstOrFail();

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertSame(0, $user->fresh()->tokens()->count());
        $this->assertNull(PersonalAccessToken::findToken($token));
    }
}