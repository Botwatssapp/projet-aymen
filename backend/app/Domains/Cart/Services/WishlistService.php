<?php

declare(strict_types=1);

namespace App\Domains\Cart\Services;

use App\Domains\Cart\Models\Wishlist;
use App\Domains\Cart\Models\WishlistItem;
use App\Domains\Catalog\Models\Product;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;

class WishlistService
{
    public function forUser(User $user): Wishlist
    {
        $wishlist = Wishlist::firstOrCreate(
            ['user_id' => $user->getKey(), 'is_default' => true],
            ['name' => 'Ma liste d\'envies'],
        );

        return $wishlist->load([
            'items.product' => fn ($q) => $q->with(['brand', 'primaryImage', 'defaultVariant']),
            'items.variant',
        ]);
    }

    public function add(User $user, string $productRef, ?string $variantRef = null, ?string $note = null): Wishlist
    {
        $wishlist = $this->forUser($user);
        $product = $this->findProduct($productRef);

        $variantId = null;

        if ($variantRef !== null && $variantRef !== '') {
            $variantId = $product->variants()->where('uuid', $variantRef)->orWhere('sku', $variantRef)->value('id');
        }

        WishlistItem::updateOrCreate(
            ['wishlist_id' => $wishlist->getKey(), 'product_id' => $product->getKey()],
            ['product_variant_id' => $variantId, 'note' => $note],
        );

        return $this->forUser($user);
    }

    public function remove(User $user, string $productRef): Wishlist
    {
        $wishlist = $this->forUser($user);
        $product = $this->findProduct($productRef);

        $deleted = $wishlist->items()->where('product_id', $product->getKey())->delete();

        if ($deleted === 0) {
            throw new DomainException('Ce produit n\'est pas dans votre liste d\'envies.', 404, 'WISHLIST_ITEM_NOT_FOUND');
        }

        return $this->forUser($user);
    }

    private function findProduct(string $reference): Product
    {
        $product = Product::query()
            ->where('slug', $reference)
            ->orWhere('uuid', $reference)
            ->first();

        if ($product === null) {
            throw new DomainException('Produit introuvable.', 404, 'PRODUCT_NOT_FOUND');
        }

        return $product;
    }
}
