<?php

declare(strict_types=1);

namespace App\Domains\Cart\Services;

use App\Domains\Cart\Models\Cart;
use App\Domains\Cart\Models\CartItem;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Services\InventoryService;
use App\Domains\Promotions\Services\CouponService;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Récupère (ou crée) le panier actif : celui de l'utilisateur connecté,
     * sinon celui rattaché au jeton invité.
     */
    public function resolve(?User $user, ?string $guestToken, bool $create = true): Cart
    {
        if ($user !== null) {
            $cart = Cart::active()->where('user_id', $user->getKey())->latest('id')->first();

            if ($cart === null && $guestToken !== null) {
                $cart = $this->attachGuestCartToUser($guestToken, $user);
            }

            if ($cart === null && $create) {
                $cart = Cart::create([
                    'user_id' => $user->getKey(),
                    'status' => Cart::STATUS_ACTIVE,
                    'currency' => config('aurous.currency', 'MAD'),
                    'expires_at' => now()->addDays(30),
                ]);
            }
        } else {
            $cart = $guestToken !== null
                ? Cart::active()->where('session_token', $guestToken)->whereNull('user_id')->first()
                : null;

            if ($cart === null && $create) {
                $token = $guestToken;

                if ($token !== null && Cart::query()->where('session_token', $token)->exists()) {
                    // Jeton déjà consommé par un compte : on ne rattache pas un panier client existant.
                    $token = Str::random(48);
                }

                $cart = Cart::create([
                    'session_token' => $token ?? Str::random(48),
                    'status' => Cart::STATUS_ACTIVE,
                    'currency' => config('aurous.currency', 'MAD'),
                    'expires_at' => now()->addDays(14),
                ]);
            }
        }

        if ($cart === null) {
            throw new DomainException('Panier introuvable.', 404, 'CART_NOT_FOUND');
        }

        return $cart->load(['items.product:id,uuid,name,slug,currency', 'items.variant']);
    }

    public function addItem(Cart $cart, string $productSlug, ?string $variantId, int $quantity): Cart
    {
        $product = Product::query()->published()->where('slug', $productSlug)->first()
            ?? Product::query()->published()->where('uuid', $productSlug)->first();

        if ($product === null) {
            throw new DomainException('Produit introuvable ou non publié.', 404, 'PRODUCT_NOT_FOUND');
        }

        $variant = $this->resolveVariant($product, $variantId);

        if ($variant !== null) {
            $this->inventory->assertCanFulfill($variant, $quantity);
        }

        DB::transaction(function () use ($cart, $product, $variant, $quantity): void {
            $existing = $cart->items()
                ->where('product_id', $product->getKey())
                ->where('product_variant_id', $variant?->getKey())
                ->first();

            if ($existing instanceof CartItem) {
                $newQuantity = $existing->quantity + $quantity;

                if ($variant !== null) {
                    $this->inventory->assertCanFulfill($variant, $newQuantity);
                }

                $existing->quantity = $newQuantity;
                $existing->recalculate();
                $existing->save();

                return;
            }

            $unitPrice = (float) ($variant->price ?? $product->price);

            $item = new CartItem([
                'cart_id' => $cart->getKey(),
                'product_id' => $product->getKey(),
                'product_variant_id' => $variant?->getKey(),
                'name' => $product->name,
                'sku' => $variant->sku ?? $product->sku,
                'variant_label' => $variant?->label(),
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
            ]);

            $item->recalculate();
            $item->save();
        });

        return $this->recalculate($cart->fresh(['items']));
    }

    public function updateQuantity(Cart $cart, string $itemId, int $quantity): Cart
    {
        $item = $this->findItem($cart, $itemId);

        if ($quantity <= 0) {
            $item->delete();

            return $this->recalculate($cart->fresh(['items']));
        }

        if ($item->variant !== null) {
            $this->inventory->assertCanFulfill($item->variant, $quantity);
        }

        $item->quantity = $quantity;
        $item->recalculate();
        $item->save();

        return $this->recalculate($cart->fresh(['items']));
    }

    public function removeItem(Cart $cart, string $itemId): Cart
    {
        $this->findItem($cart, $itemId)->delete();

        return $this->recalculate($cart->fresh(['items']));
    }

    public function clear(Cart $cart): Cart
    {
        $cart->items()->delete();

        return $this->recalculate($cart->fresh(['items']));
    }

    public function applyCoupon(Cart $cart, string $code, ?User $user): Cart
    {
        $cart->loadMissing('items');

        if ($cart->isEmpty()) {
            throw new DomainException('Impossible d\'appliquer un code sur un panier vide.', 422, 'CART_EMPTY');
        }

        $subtotal = (float) $cart->items->sum('line_total');
        $coupon = $this->coupons->validate($code, $subtotal, $user);

        $cart->coupon_code = $coupon->code;
        $cart->save();

        return $this->recalculate($cart);
    }

    public function removeCoupon(Cart $cart): Cart
    {
        $cart->coupon_code = null;
        $cart->save();

        return $this->recalculate($cart);
    }

    /**
     * Recalcule les totaux du panier (remise incluse) et les persiste.
     */
    public function recalculate(Cart $cart): Cart
    {
        $cart->loadMissing(['items.product', 'items.variant']);

        $subtotal = 0.0;

        foreach ($cart->items as $item) {
            $item->recalculate();

            if ($item->isDirty()) {
                $item->save();
            }

            $subtotal += (float) $item->line_total;
        }

        $discount = 0.0;

        if ($cart->coupon_code !== null) {
            try {
                $coupon = $this->coupons->validate($cart->coupon_code, $subtotal, $cart->user);
                $discount = $this->coupons->discountFor($coupon, $subtotal);
            } catch (DomainException) {
                // Code devenu invalide entre-temps : on le retire silencieusement.
                $cart->coupon_code = null;
            }
        }

        $cart->forceFill([
            'subtotal' => round($subtotal, 2),
            'discount_total' => round($discount, 2),
            'tax_total' => 0,
            'grand_total' => round(max(0, $subtotal - $discount) + (float) $cart->shipping_total, 2),
        ])->save();

        return $cart->load(['items.product:id,uuid,name,slug,currency', 'items.variant']);
    }

    /**
     * Point d'entrée idempotent : fusionne le panier invité (jeton) dans le compte.
     * Aucun identifiant client n'est accepté — seul le jeton invité fait foi.
     */
    public function mergeGuestCartForUser(User $user, ?string $guestToken): Cart
    {
        $guestToken = $guestToken !== null ? trim($guestToken) : '';

        if ($guestToken === '') {
            return $this->resolve($user, null);
        }

        $bound = Cart::query()
            ->where('session_token', $guestToken)
            ->whereNotNull('user_id')
            ->first();

        if ($bound !== null && (int) $bound->user_id !== (int) $user->getKey()) {
            return $this->resolve($user, null);
        }

        $merged = $this->attachGuestCartToUser($guestToken, $user);

        if ($merged !== null) {
            return $merged;
        }

        // Jeton invalide, expiré ou déjà fusionné : on renvoie le panier compte sans erreur.
        return $this->resolve($user, null);
    }

    /**
     * Fusionne le panier invité dans le panier de l'utilisateur (login / inscription / POST merge).
     */
    public function attachGuestCartToUser(string $guestToken, User $user): ?Cart
    {
        $guestToken = trim($guestToken);

        if ($guestToken === '') {
            return null;
        }

        $guestCart = Cart::active()
            ->where('session_token', $guestToken)
            ->with(['items.product', 'items.variant'])
            ->first();

        if ($guestCart === null) {
            return null;
        }

        if ($guestCart->user_id !== null) {
            if ((int) $guestCart->user_id === (int) $user->getKey()) {
                return $this->recalculate($guestCart);
            }

            // Jeton déjà rattaché à un autre compte : aucune fusion possible.
            return null;
        }

        return DB::transaction(function () use ($guestCart, $user, $guestToken): Cart {
            $userCart = Cart::query()
                ->active()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($userCart === null) {
                $guestCart->forceFill([
                    'user_id' => $user->getKey(),
                    'session_token' => null,
                    'expires_at' => now()->addDays(30),
                ])->save();

                $this->pruneAndRefreshCartLines($guestCart);
                $this->invalidateDuplicateGuestTokens($guestToken, $guestCart->getKey());

                return $this->recalculate($guestCart);
            }

            if ($userCart->coupon_code === null && $guestCart->coupon_code !== null) {
                $userCart->coupon_code = $guestCart->coupon_code;
                $userCart->save();
            }

            foreach ($guestCart->items as $item) {
                $this->mergeGuestLineIntoUserCart($userCart, $item);
            }

            $guestCart->items()->delete();
            $guestCart->forceFill([
                'status' => Cart::STATUS_CONVERTED,
                'session_token' => null,
                'coupon_code' => null,
            ])->save();

            $this->invalidateDuplicateGuestTokens($guestToken, $userCart->getKey());

            return $this->recalculate($userCart->fresh(['items.product:id,uuid,name,slug,currency', 'items.variant']));
        });
    }

    /**
     * Empêche la réutilisation d'un jeton invité sur plusieurs paniers actifs.
     */
    private function invalidateDuplicateGuestTokens(string $guestToken, int $exceptCartId): void
    {
        Cart::query()
            ->where('session_token', $guestToken)
            ->whereKeyNot($exceptCartId)
            ->update([
                'session_token' => null,
                'status' => Cart::STATUS_CONVERTED,
            ]);
    }

    /**
     * @return int Quantité effectivement fusionnée (0 si ligne ignorée).
     */
    private function mergeGuestLineIntoUserCart(Cart $userCart, CartItem $guestItem): int
    {
        $product = Product::query()->published()->find($guestItem->product_id);

        if ($product === null) {
            return 0;
        }

        $variant = $guestItem->product_variant_id !== null
            ? ProductVariant::query()->find($guestItem->product_variant_id)
            : null;

        if ($guestItem->product_variant_id !== null && $variant === null) {
            return 0;
        }

        $quantity = $guestItem->quantity;

        if ($variant !== null) {
            $quantity = min($quantity, $this->inventory->available($variant));
        }

        if ($quantity <= 0) {
            return 0;
        }

        $unitPrice = (float) ($variant?->price ?? $product->price);

        $existing = $userCart->items()
            ->where('product_id', $product->getKey())
            ->where(
                'product_variant_id',
                $variant?->getKey(),
            )
            ->first();

        if ($existing instanceof CartItem) {
            $newQuantity = $existing->quantity + $quantity;

            if ($variant !== null) {
                $newQuantity = min($newQuantity, $this->inventory->available($variant));
            }

            if ($newQuantity <= 0) {
                $existing->delete();

                return 0;
            }

            $existing->fill([
                'quantity' => $newQuantity,
                'unit_price' => $unitPrice,
                'name' => $product->name,
                'sku' => $variant->sku ?? $product->sku,
                'variant_label' => $variant?->label(),
            ]);
            $existing->recalculate();
            $existing->save();

            return $newQuantity;
        }

        $line = new CartItem([
            'cart_id' => $userCart->getKey(),
            'product_id' => $product->getKey(),
            'product_variant_id' => $variant?->getKey(),
            'name' => $product->name,
            'sku' => $variant->sku ?? $product->sku,
            'variant_label' => $variant?->label(),
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
        ]);
        $line->recalculate();
        $line->save();

        return $quantity;
    }

    /**
     * Supprime les lignes invalides et recalcule les prix catalogue avant totaux.
     */
    private function pruneAndRefreshCartLines(Cart $cart): void
    {
        $cart->loadMissing(['items.product', 'items.variant']);

        foreach ($cart->items as $item) {
            $product = Product::query()->published()->find($item->product_id);

            if ($product === null) {
                $item->delete();

                continue;
            }

            $variant = $item->product_variant_id !== null
                ? ProductVariant::query()->find($item->product_variant_id)
                : null;

            if ($item->product_variant_id !== null && $variant === null) {
                $item->delete();

                continue;
            }

            $quantity = $item->quantity;

            if ($variant !== null) {
                $quantity = min($quantity, $this->inventory->available($variant));
            }

            if ($quantity <= 0) {
                $item->delete();

                continue;
            }

            $item->fill([
                'quantity' => $quantity,
                'unit_price' => (float) ($variant?->price ?? $product->price),
                'name' => $product->name,
                'sku' => $variant->sku ?? $product->sku,
                'variant_label' => $variant?->label(),
            ]);
            $item->recalculate();
            $item->save();
        }
    }

    private function resolveVariant(Product $product, ?string $variantId): ?ProductVariant
    {
        if ($variantId !== null && $variantId !== '') {
            $variant = $product->variants()->where('uuid', $variantId)->orWhere('sku', $variantId)->first();

            if ($variant === null) {
                throw new DomainException('Déclinaison introuvable pour ce produit.', 404, 'VARIANT_NOT_FOUND');
            }

            return $variant;
        }

        // Sans déclinaison explicite : on prend celle par défaut si elle existe.
        return $product->variants()->where('is_default', true)->first()
            ?? $product->variants()->active()->orderBy('position')->first();
    }

    private function findItem(Cart $cart, string $itemId): CartItem
    {
        $item = $cart->items()->whereKey($itemId)->first();

        if ($item === null) {
            throw new DomainException('Ligne de panier introuvable.', 404, 'CART_ITEM_NOT_FOUND');
        }

        return $item;
    }
}
