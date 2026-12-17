<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderAddress;
use App\Domains\Catalog\Models\Product;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Payments\Models\Payment;
use App\Domains\Payments\Models\PaymentMethod;
use App\Domains\Users\Models\User;

trait CreatesPaidOrders
{
    protected function createPaidOrderWithCapture(
        string $orderNumber = 'ORD-REFUND-TEST',
        OrderStatus $status = OrderStatus::PAID,
        float $grandTotal = 230.00,
        string $gateway = 'stripe',
    ): Order {
        $customer = User::where('email', 'client@aurous.test')->firstOrFail();

        $order = Order::query()->create([
            'order_number' => $orderNumber,
            'user_id' => $customer->getKey(),
            'status' => $status,
            'currency' => 'MAD',
            'subtotal' => 200,
            'discount_total' => 0,
            'tax_total' => 0,
            'shipping_total' => $grandTotal - 200,
            'grand_total' => $grandTotal,
            'paid_total' => $grandTotal,
            'refunded_total' => 0,
            'customer_email' => $customer->email,
            'placed_at' => now(),
            'paid_at' => now(),
            'delivered_at' => $status === OrderStatus::DELIVERED ? now() : null,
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

        $product = Product::query()->firstOrFail();

        OrderItem::create([
            'order_id' => $order->getKey(),
            'product_id' => $product->getKey(),
            'name' => 'Huile test',
            'sku' => 'TEST-SKU',
            'unit_price' => 100,
            'quantity' => 2,
            'discount_total' => 0,
            'tax_total' => 0,
            'line_total' => 200,
        ]);

        $method = PaymentMethod::query()->where('code', 'stripe')->first()
            ?? PaymentMethod::query()->firstOrFail();

        Payment::create([
            'order_id' => $order->getKey(),
            'payment_method_id' => $method->getKey(),
            'gateway' => $gateway,
            'status' => Payment::STATUS_CAPTURED,
            'amount' => $grandTotal,
            'refunded_amount' => 0,
            'currency' => 'MAD',
            'gateway_reference' => 'pi_test_'.substr(md5($orderNumber), 0, 12),
            'captured_at' => now(),
        ]);

        return $order->fresh(['items']);
    }
}