<?php

declare(strict_types=1);

namespace App\Domains\Cart\Http\Controllers;

use App\Domains\Cart\Http\Requests\AddCartItemRequest;
use App\Domains\Cart\Http\Requests\ApplyCouponRequest;
use App\Domains\Cart\Http\Requests\UpdateCartItemRequest;
use App\Domains\Cart\Http\Resources\CartResource;
use App\Domains\Cart\Models\Cart;
use App\Domains\Cart\Services\CartService;
use App\Domains\Users\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController
{
    public function __construct(private readonly CartService $carts) {}

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(new CartResource($this->cart($request)));
    }

    /**
     * Fusion explicite panier invité → compte (idempotente, authentification requise).
     */
    public function merge(Request $request): JsonResponse
    {
        $user = $this->user($request);

        if ($user === null) {
            return ApiResponse::error('Authentification requise.', 401, [], 'UNAUTHENTICATED');
        }

        $cart = $this->carts->mergeGuestCartForUser($user, $request->header('X-Cart-Token'));

        return ApiResponse::success(new CartResource($cart), 'Panier fusionné.');
    }

    public function addItem(AddCartItemRequest $request): JsonResponse
    {
        $cart = $this->carts->addItem(
            $this->cart($request),
            $request->string('product')->toString(),
            $request->input('variant'),
            $request->integer('quantity', 1),
        );

        return ApiResponse::created(new CartResource($cart), 'Article ajouté au panier.');
    }

    public function updateItem(UpdateCartItemRequest $request, string $item): JsonResponse
    {
        $cart = $this->carts->updateQuantity($this->cart($request), $item, $request->integer('quantity'));

        return ApiResponse::success(new CartResource($cart), 'Panier mis à jour.');
    }

    public function removeItem(Request $request, string $item): JsonResponse
    {
        $cart = $this->carts->removeItem($this->cart($request), $item);

        return ApiResponse::success(new CartResource($cart), 'Article retiré du panier.');
    }

    public function clear(Request $request): JsonResponse
    {
        return ApiResponse::success(new CartResource($this->carts->clear($this->cart($request))), 'Panier vidé.');
    }

    public function applyCoupon(ApplyCouponRequest $request): JsonResponse
    {
        $cart = $this->carts->applyCoupon(
            $this->cart($request),
            $request->string('code')->toString(),
            $this->user($request),
        );

        return ApiResponse::success(new CartResource($cart), 'Code promo appliqué.');
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $cart = $this->carts->removeCoupon($this->cart($request));

        return ApiResponse::success(new CartResource($cart), 'Code promo retiré.');
    }

    /**
     * Le panier suit l'utilisateur connecté, sinon le jeton invité X-Cart-Token.
     */
    private function cart(Request $request): Cart
    {
        return $this->carts->resolve($this->user($request), $request->header('X-Cart-Token'));
    }

    /**
     * Routes panier ouvertes aux invités : on interroge explicitement le garde
     * Sanctum plutôt que le garde par défaut.
     */
    private function user(Request $request): ?User
    {
        $user = $request->user('sanctum');

        return $user instanceof User ? $user : null;
    }
}
