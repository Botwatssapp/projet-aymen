<?php

declare(strict_types=1);

namespace App\Domains\Reviews\Services;

use App\Domains\Catalog\Models\Product;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderItem;
use App\Domains\Reviews\Models\Review;
use App\Domains\Users\Models\User;
use App\Support\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Product $product, User $user, array $data): Review
    {
        $already = Review::where('product_id', $product->getKey())
            ->where('user_id', $user->getKey())
            ->exists();

        if ($already) {
            throw new DomainException('Vous avez déjà publié un avis sur ce produit.', 422, 'REVIEW_ALREADY_EXISTS');
        }

        $order = $this->findPurchaseOrder($product, $user);

        $review = DB::transaction(function () use ($product, $user, $data, $order): Review {
            $review = Review::create([
                'product_id' => $product->getKey(),
                'user_id' => $user->getKey(),
                'order_id' => $order?->getKey(),
                'author_name' => $data['author_name'] ?? $user->full_name,
                'rating' => (int) $data['rating'],
                'title' => $data['title'] ?? null,
                'body' => $data['body'] ?? null,
                'is_verified_purchase' => $order !== null,
                'status' => config('aurous.reviews.auto_approve')
                    ? Review::STATUS_APPROVED
                    : Review::STATUS_PENDING,
            ]);

            $this->refreshProductRating($product);

            return $review;
        });

        return $review;
    }

    public function moderate(Review $review, string $status, ?User $moderator = null): Review
    {
        if (! in_array($status, [Review::STATUS_APPROVED, Review::STATUS_REJECTED], true)) {
            throw new DomainException('Statut de modération invalide.', 422, 'INVALID_REVIEW_STATUS');
        }

        $review->forceFill([
            'status' => $status,
            'moderated_at' => now(),
            'moderated_by' => $moderator?->getKey(),
        ])->save();

        $this->refreshProductRating($review->product);

        return $review;
    }

    /**
     * Recalcule la note moyenne et le nombre d'avis publiés du produit.
     */
    public function refreshProductRating(Product $product): void
    {
        $stats = Review::query()
            ->where('product_id', $product->getKey())
            ->where('status', Review::STATUS_APPROVED)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();

        $product->forceFill([
            'reviews_count' => (int) ($stats->total ?? 0),
            'rating_avg' => round((float) ($stats->average ?? 0), 2),
        ])->save();
    }

    private function findPurchaseOrder(Product $product, User $user): ?Order
    {
        $orderId = OrderItem::query()
            ->where('product_id', $product->getKey())
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->getKey())
                ->whereIn('status', ['PAID', 'PROCESSING', 'SHIPPED', 'DELIVERED']))
            ->value('order_id');

        return $orderId !== null ? Order::find($orderId) : null;
    }
}
