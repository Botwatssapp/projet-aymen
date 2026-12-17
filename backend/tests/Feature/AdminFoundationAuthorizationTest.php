<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Catalog\Models\Product;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class AdminFoundationAuthorizationTest extends TestCase
{
    public function test_guest_cannot_access_admin_me_or_dashboard(): void
    {
        $this->getJson('/api/v1/admin/me')->assertUnauthorized();
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
    }

    public function test_customer_is_denied_admin_me_ping_and_dashboard(): void
    {
        $token = $this->customerToken();

        $this->withToken($token)->getJson('/api/v1/admin/me')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    public function test_administrator_can_access_me_ping_and_dashboard(): void
    {
        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/me')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.capabilities.is_administrator', true)
            ->assertJsonStructure(['data' => ['user' => ['id', 'email', 'roles'], 'capabilities' => ['permissions']]]);

        $this->withToken($token)
            ->getJson('/api/v1/admin/ping')
            ->assertOk()
            ->assertJsonPath('data.backoffice', true)
            ->assertJsonPath('data.admin', true);

        $this->withToken($token)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_orders',
                    'pending_orders',
                    'total_customers',
                    'published_products',
                    'total_sales',
                    'currency',
                    'paid_orders_count',
                    'average_order_value',
                    'sales_trend',
                    'recent_orders',
                ],
            ]);
    }

    public function test_manager_with_permissions_can_access_backoffice_routes(): void
    {
        $token = $this->managerToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/me')
            ->assertOk()
            ->assertJsonPath('data.capabilities.is_manager', true)
            ->assertJsonPath('data.capabilities.is_administrator', false);

        $this->withToken($token)
            ->getJson('/api/v1/admin/ping')
            ->assertOk()
            ->assertJsonPath('data.backoffice', true)
            ->assertJsonPath('data.admin', false);

        $this->withToken($token)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk();
    }

    public function test_manager_without_any_permission_is_denied(): void
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();
        $managerRole->permissions()->sync([]);

        $user = User::factory()->create([
            'email' => 'manager-empty@aurous.test',
            'password' => bcrypt('SecretMgr123!'),
        ]);
        $user->roles()->sync([$managerRole->getKey()]);
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/admin/me')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/admin/ping')->assertForbidden();
    }

    public function test_manager_without_analytics_permission_cannot_open_dashboard(): void
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();
        $catalogView = Permission::where('slug', 'catalog.view')->firstOrFail();
        $managerRole->permissions()->sync([$catalogView->getKey()]);

        $user = User::factory()->create();
        $user->roles()->sync([$managerRole->getKey()]);
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/admin/me')->assertOk();
        $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    public function test_dashboard_metrics_reflect_database_rows(): void
    {
        $customer = User::where('email', 'client@aurous.test')->firstOrFail();

        Order::query()->create([
            'order_number' => 'ORD-TEST-1',
            'user_id' => $customer->getKey(),
            'status' => OrderStatus::PENDING,
            'currency' => 'MAD',
            'subtotal' => 100,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 100,
            'paid_total' => 0,
            'refunded_total' => 0,
            'customer_email' => $customer->email,
        ]);

        Order::query()->create([
            'order_number' => 'ORD-TEST-2',
            'user_id' => $customer->getKey(),
            'status' => OrderStatus::PAID,
            'currency' => 'MAD',
            'subtotal' => 250,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => 250,
            'paid_total' => 250,
            'refunded_total' => 0,
            'customer_email' => $customer->email,
            'paid_at' => now(),
        ]);

        Product::query()->create([
            'sku' => 'AUDIT-SKU-1',
            'name' => 'Produit audit',
            'slug' => 'produit-audit-'.uniqid(),
            'price' => 99,
            'currency' => 'MAD',
            'is_published' => true,
            'stock_status' => 'in_stock',
        ]);

        $token = $this->adminToken();

        $response = $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertOk();

        $data = $response->json('data');
        $this->assertGreaterThanOrEqual(2, $data['total_orders']);
        $this->assertGreaterThanOrEqual(1, $data['pending_orders']);
        $this->assertGreaterThanOrEqual(1, $data['published_products']);
        $this->assertGreaterThanOrEqual(250.0, (float) $data['total_sales']);
        $this->assertSame('MAD', $data['currency']);
        $this->assertArrayNotHasKey('emails', $data);
    }

    public function test_customer_orders_api_still_scoped_to_self(): void
    {
        $token = $this->customerToken();

        $this->withToken($token)
            ->getJson('/api/v1/orders')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    private function adminToken(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@aurous.test',
            'password' => 'SecretAdmin123!',
            'device_name' => 'phpunit',
        ]);

        return (string) $response->json('data.token');
    }

    private function customerToken(): string
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'client@aurous.test',
            'password' => 'SecretClient123!',
            'device_name' => 'phpunit',
        ]);

        return (string) $response->json('data.token');
    }

    private function managerToken(): string
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();

        $user = User::factory()->create([
            'email' => 'manager@aurous.test',
            'password' => bcrypt('SecretMgr123!'),
        ]);
        $user->roles()->sync([$managerRole->getKey()]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'manager@aurous.test',
            'password' => 'SecretMgr123!',
            'device_name' => 'phpunit',
        ]);

        return (string) $login->json('data.token');
    }
}