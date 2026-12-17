<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Requests\ProductIndexRequest;
use App\Domains\Catalog\Http\Resources\ProductDetailResource;
use App\Domains\Catalog\Http\Resources\ProductResource;
use App\Domains\Catalog\Services\ProductQueryService;
use App\Domains\Catalog\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController
{
    public function __construct(private readonly ProductQueryService $products) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $paginator = $this->products->paginate($request->validated());

        return ApiResponse::paginated($paginator, ProductResource::class);
    }

    public function featured(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 3);

        return ApiResponse::success(
            ProductResource::collection($this->products->featured($limit)),
        );
    }

    public function related(Request $request, string $slug): JsonResponse
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with('categories:id')
            ->firstOrFail();

        $limit = $request->integer('limit', 4);

        return ApiResponse::success(
            ProductResource::collection($this->products->related($product, $limit)),
        );
    }

    public function show(string $slug): JsonResponse
    {
        $product = $this->products->findBySlug($slug);

        return ApiResponse::success(new ProductDetailResource($product));
    }

    public function filters(): JsonResponse
    {
        return ApiResponse::success([
            'price_range' => $this->products->priceRange(),
            'sorts' => [
                'newest', 'price_asc', 'price_desc', 'name_asc', 'name_desc', 'rating', 'popularity',
            ],
        ]);
    }
}
