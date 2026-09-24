<?php

declare(strict_types=1);

namespace App\Domains\Reviews\Http\Controllers;

use App\Domains\Catalog\Models\Product;
use App\Domains\Reviews\Http\Requests\StoreReviewRequest;
use App\Domains\Reviews\Http\Resources\ReviewResource;
use App\Domains\Reviews\Models\Review;
use App\Domains\Reviews\Services\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(Request $request, string $slug): JsonResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $paginator = Review::query()
            ->approved()
            ->where('product_id', $product->getKey())
            ->with(['user:id,first_name,last_name', 'images'])
            ->latest('created_at')
            ->paginate(min(max($request->integer('per_page', 10), 1), 50))
            ->withQueryString();

        return ApiResponse::paginated($paginator, ReviewResource::class, null);
    }

    public function summary(string $slug): JsonResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $distribution = Review::query()
            ->approved()
            ->where('product_id', $product->getKey())
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return ApiResponse::success([
            'rating_avg' => round((float) $product->rating_avg, 2),
            'reviews_count' => (int) $product->reviews_count,
            'distribution' => collect(range(5, 1))
                ->mapWithKeys(fn (int $star) => [$star => (int) ($distribution[$star] ?? 0)])
                ->all(),
        ]);
    }

    public function store(StoreReviewRequest $request, string $slug): JsonResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $review = $this->reviews->create($product, $request->user(), $request->validated());

        $message = $review->status === Review::STATUS_APPROVED
            ? 'Merci, votre avis est publié.'
            : 'Merci, votre avis sera publié après modération.';

        return ApiResponse::created(new ReviewResource($review), $message);
    }
}
