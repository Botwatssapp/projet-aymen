<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Auth\Models\Permission;
use App\Domains\Auth\Models\Role;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderAddress;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Users\Models\User;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    public function test_guest_cannot_list_admin_orders(): void
    {
        $this->getJson('/api/v1/admin/orders')->assertUnauthorized();
    }

    public function test_customer_denied_admin_orders(): void
    {
        $token = $this->customerToken();
        $this->withToken($token)->getJson('/api/v1/admin/orders')->assertForbidden();
    }

    public function test_manager_without_orders_view_is_denied(): void
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();
        $managerRole->permissions()->sync([]);

        $user = User::factory()->create();
        $user->roles()->sync([$managerRole->getKey()]);
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/admin/orders')->assertForbidden();
    }

    public function test_manager_with_orders_view_can_list(): void
    {
        $order = $this->createSampleOrder('ORD-LIST-1', OrderStatus::PROCESSING);
        $token = $this->managerWithPermissions(['orders.view']);

        $this->withToken($token)
            ->getJson('/api/v1/admin/orders?q='.$order->order_number)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.order_number', $order->order_number);
    }

    public function test_admin_can_filter_by_status_and_payment_status(): void
    {
        $this->createSampleOrder('ORD-PENDING', OrderStatus::PENDING);
        $paid = $this->createSampleOrder('ORD-PAID-F', OrderStatus::PAID);

        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/orders?status=PAID')
            ->assertOk()
            ->assertJsonPath('data.0.order_number', $paid->order_number);

        $this->withToken($token)
            ->getJson('/api/v1/admin/orders?payment_status=paid')
            ->assertOk()
            ->assertJsonPath('data.0.order_number', $paid->order_number);
    }

    public function test_order_detail_includes_fulfillment_fields(): void
    {
        $order = $this->createSampleOrder('ORD-DETAIL', OrderStatus::PROCESSING);
        $token = $this->adminToken();

        $this->withToken($token)
            ->getJson('/api/v1/admin/orders/'.$order->uuid)
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonStructure([
                'data' => [
                    'customer',
                    'items',
                    'addresses',
                    'history',
                    'allowed_admin_transitions',
                ],
            ]);
    }

    public function test_valid_status_transition_records_history(): void
    {
        $order = $this->createSampleOrder('ORD-TRANS', OrderStatus::PAID);
        $token = $this->adminToken();

        $before = OrderStatusHistory::where('order_id', $order->getKey())->count();

        $this->withToken($token)
            ->patchJson('/api/v1/admin/orders/'.$order->uuid.'/status', [
                'status' => OrderStatus::PROCESSING->value,
                'comment' => 'Préparation',
            ])
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::PROCESSING->value);

        $this->assertGreaterThan($before, OrderStatusHistory::where('order_id', $order->getKey())->count());
    }

    public function test_cannot_force_paid_status_without_payment(): void
    {
        $order = $this->createSampleOrder('ORD-NO-PAID', OrderStatus::PENDING);
        $token = $this->adminToken();

        $this->withToken($token)
            ->patchJson('/api/v1/admin/orders/'.$order->uuid.'/status', [
                'status' => OrderStatus::PAID->value,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_STATUS_TRANSITION');
    }

    public function test_cannot_revive_cancelled_order(): void
    {
        $order = $this->createSampleOrder('ORD-CANC', OrderStatus::CANCELLED);
        $token = $this->adminToken();

        $this->withToken($token)
            ->patchJson('/api/v1/admin/orders/'.$order->uuid.'/status', [
                'status' => OrderStatus::PROCESSING->value,
            ])
            ->assertStatus(422);
    }

    public function test_payment_fields_cannot_be_forged_on_status_update(): void
    {
        $order = $this->createSampleOrder('ORD-FORGE', OrderStatus::PAID);
        $token = $this->adminToken();

        $this->withToken($token)
            ->patchJson('/api/v1/admin/orders/'.$order->uuid.'/status', [
                'status' => OrderStatus::PROCESSING->value,
                'paid_total' => 9999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['paid_total']);
    }

    public function test_shipping_update_requires_permission(): void
    {
        $order = $this->createSampleOrder('ORD-SHIP', OrderStatus::PROCESSING);
        $token = $this->managerWithPermissions(['orders.view', 'orders.manage']);

        $this->withToken($token)
            ->patchJson('/api/v1/admin/orders/'.$order->uuid.'/shipping', [
                'tracking_number' => 'TRK-123',
            ])
            ->assertForbidden();
    }

    public function test_shipping_update_with_permission(): void
    {
        $order = $this->createSampleOrder('ORD-SHIP2', OrderStatus::PROCESSING);
        $token = $this->managerWithPermissions(['orders.view', 'orders.manage_shipping']);

        $this->withToken($token)
            ->patchJson('/api/v1/admin/orders/'.$order->uuid.'/shipping', [
                'carrier' => 'Amana',
                'tracking_number' => 'TRK-456',
            ])
            ->assertOk()
            ->assertJsonPath('data.shipments.0.tracking_number', 'TRK-456');
    }

  public function test_customer_orders_index_unchanged(): void
    {
        $token = $this->customerToken();
        $this->withToken($token)->getJson('/api/v1/orders')->assertOk();
    }

    private function createSampleOrder(string $number, OrderStatus $status): Order
    {
        $customer = User::where('email', 'client@aurous.test')->firstOrFail();

        $order = Order::query()->create([
            'order_number' => $number,
            'user_id' => $customer->getKey(),
            'status' => $status,
            'currency' => 'MAD',
            'subtotal' => 200,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => 30,
            'grand_total' => 230,
            'paid_total' => $status->isPaid() ? 230 : 0,
            'refunded_total' => 0,
            'customer_email' => $customer->email,
            'placed_at' => now(),
        ]);

        OrderAddress::create([
            'order_id' => $order->getKey(),
            'type' => 'shipping',
            'first_name' => 'Amina',
            'last_name' => 'Benali',
            'line1' => '12 Rue Atlas',
            'city' => 'Casablanca',
            'country_code' => 'MA',
            'phone' => '+212600000099',
        ]);

        return $order->fresh();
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

    /**
     * @param  list<string>  $permissionSlugs
     */
    private function managerWithPermissions(array $permissionSlugs): string
    {
        $managerRole = Role::where('slug', Role::MANAGER)->firstOrFail();
        $ids = Permission::whereIn('slug', $permissionSlugs)->pluck('id')->all();
        $managerRole->permissions()->sync($ids);

        $user = User::factory()->create();
        $user->roles()->sync([$managerRole->getKey()]);

        return $user->createToken('phpunit')->plainTextToken;
    }
}