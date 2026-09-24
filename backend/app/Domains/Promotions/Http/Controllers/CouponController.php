<?php

declare(strict_types=1);

namespace App\Domains\Promotions\Http\Controllers;

use App\Domains\Promotions\Services\CouponService;
use App\Domains\Users\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController
{
    public function __construct(private readonly CouponService $coupons) {}

    /**
     * Vérifie un code promo sans l'appliquer (aperçu de la remise).
     */
    public function validateCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $user = $request->user('sanctum');

        $coupon = $this->coupons->validate(
            $validated['code'],
            (float) $validated['subtotal'],
            $user instanceof User ? $user : null,
        );

        return ApiResponse::success([
            'code' => $coupon->code,
            'type' => $coupon->type,
            'description' => $coupon->description,
            'discount' => $this->coupons->discountFor($coupon, (float) $validated['subtotal']),
            'free_shipping' => $coupon->type === 'free_shipping',
        ], 'Code promo valide.');
    }
}
