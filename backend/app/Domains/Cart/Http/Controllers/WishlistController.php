<?php

declare(strict_types=1);

namespace App\Domains\Cart\Http\Controllers;

use App\Domains\Cart\Http\Requests\AddWishlistItemRequest;
use App\Domains\Cart\Http\Resources\WishlistResource;
use App\Domains\Cart\Services\WishlistService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController
{
    public function __construct(private readonly WishlistService $wishlists) {}

    public function index(Request $request): JsonResponse
    {
        $wishlist = $this->wishlists->forUser($request->user());

        return ApiResponse::success(new WishlistResource($wishlist));
    }

    public function store(AddWishlistItemRequest $request): JsonResponse
    {
        $wishlist = $this->wishlists->add(
            $request->user(),
            $request->string('product')->toString(),
            $request->input('variant'),
            $request->input('note'),
        );

        return ApiResponse::created(new WishlistResource($wishlist), 'Produit ajouté à votre liste d\'envies.');
    }

    public function destroy(Request $request, string $product): JsonResponse
    {
        $wishlist = $this->wishlists->remove($request->user(), $product);

        return ApiResponse::success(new WishlistResource($wishlist), 'Produit retiré de votre liste d\'envies.');
    }
}
