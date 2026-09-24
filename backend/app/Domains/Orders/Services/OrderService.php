<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Cart\Models\Cart;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderAddress;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Orders\Models\OrderStatusHistory;
use App\Domains\Promotions\Services\CouponService;
use App\Domains\Shipping\Services\ShippingService;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;
use App\Support\Http\Middleware\CorrelationId;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
        private readonly ShippingService $shipping,
    ) {}

    /**
     * Transforme un panier en commande : totaux figés, stock réservé,
     * panier marqué converti. Tout est atomique.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromCart(Cart $cart, array $data, ?User $user = null): Order
    {
        $cart->loadMissing(['items.product', 'items.variant']);

        if ($cart->isEmpty()) {
            throw new DomainException('Votre panier est vide.', 422, 'CART_EMPTY');
        }

        // Contrôle du stock avant toute écriture.
        foreach ($cart->items as $item) {
            if ($item->variant !== null) {
                $this->inventory->assertCanFulfill($item->variant, $item->quantity);
            }
        }

        $shippingAddress = $data['shipping_address'];
        // L'adresse de facturation hérite de la livraison pour les champs absents.
        $billingAddress = array_merge($shippingAddress, array_filter($data['billing_address'] ?? []));

        $subtotal = round((float) $cart->items->sum('line_total'), 2);
        $weight = $this->cartWeight($cart);

        $coupon = null;
        $discount = 0.0;

        if ($cart->coupon_code !== null) {
            $coupon = $this->coupons->validate($cart->coupon_code, $subtotal, $user);
            $discount = $this->coupons->discountFor($coupon, $subtotal);
        }

        $shippingCost = 0.0;
        $shippingMethod = null;

        if (! empty($data['shipping_method'])) {
            $shippingMethod = $this->shipping->resolve(
                (string) $data['shipping_method'],
                (string) $shippingAddress['country_code'],
            );
            $shippingCost = $shippingMethod->costFor($subtotal - $discount, $weight);
        }

        if ($coupon !== null && $coupon->type === 'free_shipping') {
            $shippingCost = 0.0;
        }

        $grandTotal = round(max(0, $subtotal - $discount) + $shippingCost, 2);

        $order = DB::transaction(function () use (
            $cart, $user, $data, $shippingAddress, $billingAddress,
            $subtotal, $discount, $shippingCost, $grandTotal, $coupon
        ): Order {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user?->getKey(),
                'status' => OrderStatus::PENDING,
                'currency' => $cart->currency,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'tax_total' => 0,
                'shipping_total' => $shippingCost,
                'grand_total' => $grandTotal,
                'coupon_code' => $cart->coupon_code,
                'customer_email' => $data['customer_email'] ?? $user?->email,
                'customer_phone' => $data['customer_phone'] ?? $shippingAddress['phone'] ?? $user?->phone,
                'customer_note' => $data['customer_note'] ?? null,
                'placed_at' => now(),
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 255),
                'correlation_id' => request()->header(CorrelationId::HEADER),
                'meta' => [
                    'shipping_method' => $data['shipping_method'] ?? null,
                    'payment_method' => $data['payment_method'] ?? null,
                ],
            ]);

            foreach ($cart->items as $item) {
                OrderItem::create([
                    'order_id' => $order->getKey(),
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'variant_label' => $item->variant_label,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'discount_total' => $item->discount_total,
                    'tax_total' => 0,
                    'line_total' => $item->line_total,
                    'options' => $item->options,
                ]);
            }

            OrderAddress::create(['order_id' => $order->getKey(), 'type' => 'shipping'] + $shippingAddress);
            OrderAddress::create(['order_id' => $order->getKey(), 'type' => 'billing'] + $billingAddress);

            $this->recordStatus($order, null, OrderStatus::PENDING, 'Commande créée.');

            // Réservation du stock : libérée si le paiement échoue ou expire.
            foreach ($cart->items as $item) {
                if ($item->variant !== null) {
                    $this->inventory->reserve($item->variant, $item->quantity, Order::class, $order->getKey());
                }
            }

            if ($coupon !== null) {
                $this->coupons->recordUsage($coupon, $order, (float) $order->discount_total, $order->user);
            }

            $cart->forceFill(['status' => Cart::STATUS_CONVERTED])->save();

            return $order;
        });

        event(new OrderPlaced($order));

        return $order->load(['items', 'addresses', 'statusHistories']);
    }

    public function transitionTo(Order $order, OrderStatus $target, ?string $comment = null, ?User $actor = null): Order
    {
        $current = $order->status;

        if ($current === $target) {
            return $order;
        }

        if (! $current->canTransitionTo($target)) {
            throw new DomainException(
                sprintf('Transition « %s » → « %s » non autorisée.', $current->value, $target->value),
                422,
                'INVALID_STATUS_TRANSITION',
            );
        }

        DB::transaction(function () use ($order, $current, $target, $comment, $actor): void {
            $timestamps = match ($target) {
                OrderStatus::PAID => ['paid_at' => now(), 'paid_total' => $order->grand_total],
                OrderStatus::SHIPPED => ['shipped_at' => now()],
                OrderStatus::DELIVERED => ['delivered_at' => now()],
                OrderStatus::CANCELLED => ['cancelled_at' => now(), 'cancel_reason' => $comment],
                default => [],
            };

            $order->forceFill(['status' => $target] + $timestamps)->save();

            $this->recordStatus($order, $current, $target, $comment, $actor);

            $order->loadMissing('items.variant');

            // Sortie définitive du stock au paiement, libération à l'annulation.
            foreach ($order->items as $item) {
                if ($item->variant === null) {
                    continue;
                }

                if ($target === OrderStatus::PAID) {
                    $this->inventory->commit($item->variant, $item->quantity, Order::class, $order->getKey());
                } elseif (in_array($target, [OrderStatus::CANCELLED, OrderStatus::PAYMENT_FAILED], true)) {
                    $this->inventory->release($item->variant, $item->quantity, Order::class, $order->getKey());
                }
            }
        });

        return $order->refresh();
    }

    public function cancel(Order $order, ?string $reason = null, ?User $actor = null): Order
    {
        return $this->transitionTo($order, OrderStatus::CANCELLED, $reason ?? 'Annulée par le client.', $actor);
    }

    private function recordStatus(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        ?string $comment = null,
        ?User $actor = null,
    ): void {
        OrderStatusHistory::create([
            'order_id' => $order->getKey(),
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'comment' => $comment,
            'user_id' => $actor?->getKey(),
        ]);
    }

    private function cartWeight(Cart $cart): float
    {
        return (float) $cart->items->sum(function ($item): float {
            $unitWeight = (float) ($item->variant->weight ?? $item->product->weight ?? 0);

            return $unitWeight * $item->quantity;
        });
    }

    private function generateOrderNumber(): string
    {
        $prefix = config('aurous.order_number_prefix', 'AUR');

        do {
            $number = sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(6)));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
