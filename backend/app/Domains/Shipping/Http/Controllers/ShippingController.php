<?php

declare(strict_types=1);

namespace App\Domains\Shipping\Http\Controllers;

use App\Domains\Cart\Services\CartService;
use App\Domains\Shipping\Services\ShippingService;
use App\Domains\Users\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController
{
    public function __construct(
        private readonly ShippingService $shipping,
        private readonly CartService $carts,
    ) {}

    public function methods(Request $request): JsonResponse
    {
        $country = strtoupper((string) $request->query('country', 'MA'));

        return ApiResponse::success(
            $this->shipping->quote($country, 0.0, 0.0),
            'Modes de livraison disponibles.',
        );
    }

    /**
     * Devis basé sur le panier courant (total + poids réels).
     */
    public function quote(Request $request): JsonResponse
    {
        $country = strtoupper((string) $request->query('country', 'MA'));

        $user = $request->user('sanctum');
        $cart = $this->carts->resolve(
            $user instanceof User ? $user : null,
            $request->header('X-Cart-Token'),
        );

        $weight = (float) $cart->items->sum(
            fn ($item) => (float) ($item->variant->weight ?? $item->product->weight ?? 0) * $item->quantity
        );

        $total = max(0.0, (float) $cart->subtotal - (float) $cart->discount_total);

        return ApiResponse::success([
            'country' => $country,
            'cart_total' => $total,
            'weight_kg' => round($weight, 3),
            'options' => $this->shipping->quote($country, $total, $weight),
        ]);
    }
}
