<?php

declare(strict_types=1);

namespace App\Domains\Orders\Services;

use App\Domains\Cart\Models\Cart;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Orders\Contracts\OrderRefundTransitionGrant;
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
        private readonly OrderInventoryTransitionPolicy $inventoryPolicy,
    ) {}

    /**
     * Transforme un panier en commande : totaux figés, stock réservé,
     * panier marqué converti. Tout est atomique.
     *
     * @param  array<string, mixed>  $data
     */
    public function createFromCart(Cart $cart, array $data, ?User $user = null): Order
    {
        $shippingAddress = $data['shipping_address'];
        // L'adresse de facturation hérite de la livraison pour les champs absents.
        $billingAddress = array_merge($shippingAddress, array_filter($data['billing_address'] ?? []));

        $order = DB::transaction(function () use ($cart, $user, $data, $shippingAddress, $billingAddress): Order {
            $lockedCart = Cart::query()->whereKey($cart->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedCart->status !== Cart::STATUS_ACTIVE) {
                throw new DomainException('Ce panier a déjà été converti.', 422, 'CART_ALREADY_CONVERTED');
            }

            $lockedCart->loadMissing(['items.product', 'items.variant']);

            if ($lockedCart->isEmpty()) {
                throw new DomainException('Votre panier est vide.', 422, 'CART_EMPTY');
            }

            $this->assertCartPurchasable($lockedCart);

            foreach ($lockedCart->items as $item) {
                $item->recalculate();

                if ($item->isDirty()) {
                    $item->save();
                }
            }

            foreach ($lockedCart->items as $item) {
                if ($item->variant !== null) {
                    $this->inventory->assertCanFulfill($item->variant, $item->quantity);
                }
            }

            $subtotal = round((float) $lockedCart->items->sum('line_total'), 2);
            $weight = $this->cartWeight($lockedCart);

            $coupon = null;
            $discount = 0.0;

            if ($lockedCart->coupon_code !== null) {
                $coupon = $this->coupons->validate($lockedCart->coupon_code, $subtotal, $user);
                $discount = $this->coupons->discountFor($coupon, $subtotal);
            }

            $shippingCost = 0.0;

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

            $couponForPersistence = $coupon;
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user?->getKey(),
                'status' => OrderStatus::PENDING,
                'currency' => $lockedCart->currency,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'tax_total' => 0,
                'shipping_total' => $shippingCost,
                'grand_total' => $grandTotal,
                'coupon_code' => $lockedCart->coupon_code,
                'customer_email' => $data['customer_email'] ?? $user?->email,
                'customer_phone' => $data['customer_phone'] ?? $shippingAddress['phone'] ?? $user?->phone,
                'customer_note' => $data['customer_note'] ?? null,
                'placed_at' => now(),
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 255),
                'correlation_id' => request()->header(CorrelationId::HEADER),
                'meta' => [
                    'shipping_method' => $data['shipping_method'] ?? null,
                ],
            ]);

            foreach ($lockedCart->items as $item) {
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
            foreach ($lockedCart->items as $item) {
                if ($item->variant !== null) {
                    $this->inventory->reserve($item->variant, $item->quantity, Order::class, $order->getKey());
                }
            }

            if ($couponForPersistence !== null) {
                $this->coupons->recordUsage($couponForPersistence, $order, (float) $order->discount_total, $order->user);
            }

            $lockedCart->forceFill(['status' => Cart::STATUS_CONVERTED])->save();

            return $order;
        });

        event(new OrderPlaced($order));

        return $order->load(['items', 'addresses', 'statusHistories']);
    }

    public function transitionTo(Order $order, OrderStatus $target, ?string $comment = null, ?User $actor = null): Order
    {
        if ($target === OrderStatus::REFUNDED) {
            throw new DomainException(
                'Le statut REFUNDED est réservé au flux remboursement.',
                422,
                'REFUND_TRANSITION_FORBIDDEN',
            );
        }

        return $this->transitionToWithRefundGrant($order, $target, $comment, $actor, null);
    }

    public function transitionToWithRefundGrant(
        Order $order,
        OrderStatus $target,
        ?string $comment = null,
        ?User $actor = null,
        ?OrderRefundTransitionGrant $grant = null,
    ): Order {
        if ($target === OrderStatus::REFUNDED && $grant === null) {
            throw new DomainException(
                'Le statut REFUNDED est réservé au flux remboursement.',
                422,
                'REFUND_TRANSITION_FORBIDDEN',
            );
        }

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

        DB::transaction(function () use ($order, $target, $comment, $actor): void {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $current = $locked->status;

            if ($current === $target) {
                return;
            }

            if (! $current->canTransitionTo($target)) {
                throw new DomainException(
                    sprintf('Transition « %s » → « %s » non autorisée.', $current->value, $target->value),
                    422,
                    'INVALID_STATUS_TRANSITION',
                );
            }

            $timestamps = match ($target) {
                OrderStatus::PAID => ['paid_at' => now(), 'paid_total' => $locked->grand_total],
                OrderStatus::SHIPPED => ['shipped_at' => now()],
                OrderStatus::DELIVERED => ['delivered_at' => now()],
                OrderStatus::CANCELLED => ['cancelled_at' => now(), 'cancel_reason' => $comment],
                default => [],
            };

            $locked->forceFill(['status' => $target] + $timestamps)->save();

            $this->recordStatus($locked, $current, $target, $comment, $actor);

            $locked->loadMissing('items.variant');

            foreach ($locked->items as $item) {
                if ($item->variant === null) {
                    continue;
                }

                if ($target === OrderStatus::PAID) {
                    $this->inventory->commit($item->variant, $item->quantity, Order::class, $locked->getKey());
                } elseif ($this->inventoryPolicy->shouldReleaseUncommittedReservation($current, $target)) {
                    $outstanding = $this->inventory->reservedOutstandingForOrderVariant(
                        $locked->getKey(),
                        $item->variant->getKey(),
                        Order::class,
                    );

                    if ($outstanding <= 0) {
                        continue;
                    }

                    $this->inventory->releaseForOrderReference(
                        $item->variant,
                        $item->quantity,
                        Order::class,
                        $locked->getKey(),
                    );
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

    private function assertCartPurchasable(Cart $cart): void
    {
        foreach ($cart->items as $item) {
            $product = $item->product;

            if ($product === null || ! $product->is_published) {
                throw new DomainException(
                    sprintf('Le produit « %s » n\'est plus disponible.', $item->name),
                    422,
                    'PRODUCT_UNAVAILABLE',
                );
            }

            if ($item->variant !== null && ! $item->variant->is_active) {
                throw new DomainException(
                    sprintf('La variante « %s » n\'est plus disponible.', $item->variant_label ?? $item->name),
                    422,
                    'VARIANT_UNAVAILABLE',
                );
            }
        }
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
