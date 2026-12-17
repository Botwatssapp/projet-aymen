<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    public function test_dashboard_returns_zeros_when_no_orders(): void
    {
        Order::query()->delete();

        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_orders', 0)
            ->assertJsonPath('data.pending_orders', 0)
            ->assertJsonPath('data.total_sales', 0)
            ->assertJsonPath('data.average_order_value', 0)
            ->assertJsonPath('data.paid_orders_count', 0)
            ->assertJsonPath('data.recent_orders', [])
            ->assertJsonCount(7, 'data.sales_trend');
    }

    public function test_sales_exclude_cancelled_unpaid_and_refunded_orders(): void
    {
        Order::query()->delete();

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();

        $this->createOrder($customer, 'ORD-CANCEL', OrderStatus::CANCELLED, 500);
        $this->createOrder($customer, 'ORD-PENDING', OrderStatus::PENDING, 50);
        $this->createOrder($customer, 'ORD-FAILED', OrderStatus::PAYMENT_FAILED, 75);
        $this->createOrder($customer, 'ORD-REFUND', OrderStatus::REFUNDED, 200);
        $this->createOrder($customer, 'ORD-PAID', OrderStatus::PAID, 100);
        $this->createOrder($customer, 'ORD-SHIP', OrderStatus::SHIPPED, 150);

        $token = $this->adminToken();

        $response = $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertOk();

        $data = $response->json('data');
        $this->assertSame(6, $data['total_orders']);
        $this->assertSame(1, $data['pending_orders']);
        $this->assertSame(250.0, (float) $data['total_sales']);
        $this->assertSame(2, $data['paid_orders_count']);
        $this->assertSame(125.0, (float) $data['average_order_value']);
    }

    public function test_recent_orders_contain_no_customer_personal_fields(): void
    {
        Order::query()->delete();

        $customer = User::where('email', 'client@aurous.test')->firstOrFail();
        $order = $this->createOrder($customer, 'ORD-RECENT', OrderStatus::PAID, 320);
        $order->items()->create([
            'name' => 'Huile visible',
            'sku' => 'SKU-1',
            'unit_price' => 320,
            'quantity' => 1,
            'discount_total' => 0,
            'tax_total' => 0,
            'line_total' => 320,
        ]);

        $token = $this->adminToken();
        $response = $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertOk();

        $recent = $response->json('data.recent_orders.0');
        $this->assertSame('ORD-RECENT', $recent['order_number']);
        $this->assertArrayNotHasKey('customer_email', $recent);
        $this->assertArrayNotHasKey('customer_name', $recent);
        $this->assertArrayNotHasKey('user_id', $recent);
        $this->assertSame('Huile visible', $recent['line_preview']);
    }

    public function test_dashboard_denied_without_analytics_permission(): void
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();
        $catalogView = Permission::where('slug', 'catalog.view')->firstOrFail();
        $managerRole->permissions()->sync([$catalogView->getKey()]);

        $user = User::factory()->create();
        $user->roles()->sync([$managerRole->getKey()]);
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }

    public function test_dashboard_response_shape(): void
    {
        $token = $this->adminToken();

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

    private function createOrder(User $customer, string $number, OrderStatus $status, float $total): Order
    {
        return Order::query()->create([
            'order_number' => $number,
            'user_id' => $customer->getKey(),
            'status' => $status,
            'currency' => 'MAD',
            'subtotal' => $total,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 0,
            'grand_total' => $total,
            'paid_total' => $status->isPaid() ? $total : 0,
            'refunded_total' => 0,
            'customer_email' => $customer->email,
            'placed_at' => now(),
        ]);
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
}