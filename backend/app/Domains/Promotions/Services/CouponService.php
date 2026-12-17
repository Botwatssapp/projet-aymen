<?php

declare(strict_types=1);

namespace App\Domains\Promotions\Services;

use App\Domains\Orders\Models\Order;
use App\Domains\Promotions\Models\Coupon;
use App\Domains\Promotions\Models\CouponUsage;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;

class CouponService
{
    /**
     * Résout et valide un code promo pour un sous-total et un client donnés.
     */
    public function validate(string $code, float $subtotal, ?User $user = null): Coupon
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if ($coupon === null) {
            throw new DomainException('Ce code promo est introuvable.', 422, 'COUPON_NOT_FOUND');
        }

        if (! $coupon->is_active) {
            throw new DomainException('Ce code promo n\'est plus actif.', 422, 'COUPON_INACTIVE');
        }

        if (! $coupon->hasStarted()) {
            throw new DomainException('Ce code promo n\'est pas encore valable.', 422, 'COUPON_NOT_STARTED');
        }

        if ($coupon->hasExpired()) {
            throw new DomainException('Ce code promo a expiré.', 422, 'COUPON_EXPIRED');
        }

        if ($coupon->hasReachedGlobalLimit()) {
            throw new DomainException('Ce code promo a atteint sa limite d\'utilisation.', 422, 'COUPON_LIMIT_REACHED');
        }

        if ($coupon->min_cart_total !== null && $subtotal < (float) $coupon->min_cart_total) {
            throw new DomainException(
                sprintf('Ce code nécessite un panier minimum de %s.', number_format((float) $coupon->min_cart_total, 2)),
                422,
                'COUPON_MIN_TOTAL',
            );
        }

        if ($user !== null) {
            $this->assertUserEligible($coupon, $user);
        }

        return $coupon;
    }

    public function discountFor(Coupon $coupon, float $subtotal): float
    {
        return $coupon->discountFor($subtotal);
    }

    public function recordUsage(Coupon $coupon, Order $order, float $discount, ?User $user = null): CouponUsage
    {
        $coupon->increment('used_count');

        return CouponUsage::create([
            'coupon_id' => $coupon->getKey(),
            'user_id' => $user?->getKey() ?? $order->user_id,
            'order_id' => $order->getKey(),
            'discount_amount' => $discount,
            'used_at' => now(),
        ]);
    }

    private function assertUserEligible(Coupon $coupon, User $user): void
    {
        if ($coupon->usage_limit_per_user !== null) {
            $used = CouponUsage::where('coupon_id', $coupon->getKey())
                ->where('user_id', $user->getKey())
                ->count();

            if ($used >= $coupon->usage_limit_per_user) {
                throw new DomainException(
                    'Vous avez déjà utilisé ce code promo.',
                    422,
                    'COUPON_USER_LIMIT_REACHED',
                );
            }
        }

        if ($coupon->first_order_only && $user->orders()->exists()) {
            throw new DomainException(
                'Ce code est réservé à une première commande.',
                422,
                'COUPON_FIRST_ORDER_ONLY',
            );
        }
    }
}
