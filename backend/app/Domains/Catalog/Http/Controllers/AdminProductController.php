<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Resources\ProductDetailResource;
use App\Domains\Catalog\Http\Resources\ProductResource;
use App\Domains\Catalog\Models\Brand;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\ProductVariant;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class AdminProductController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', 'unique:products,slug'],
            'sku' => ['sometimes', 'nullable', 'string', 'max:64'],
            'brand_id' => ['sometimes', 'nullable', 'integer', 'exists:brands,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_published' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        $brandId = $data['brand_id'] ?? Brand::query()->value('id');
        $slug = $data['slug'] ?? $this->uniqueSlug($data['name']);

        $product = Product::create([
            'brand_id' => $brandId,
            'name' => $data['name'],
            'slug' => $slug,
            'sku' => $data['sku'] ?? strtoupper(Str::random(8)),
            'price' => $data['price'],
            'currency' => strtoupper($data['currency'] ?? 'MAD'),
            'short_description' => $data['short_description'] ?? null,
            'is_published' => (bool) ($data['is_published'] ?? false),
            'published_at' => ($data['is_published'] ?? false) ? now() : null,
            'stock_status' => Product::STOCK_OUT,
        ]);

        if (! empty($data['category_ids'])) {
            $product->categories()->sync($data['category_ids']);
        }

        $variant = ProductVariant::create([
            'product_id' => $product->getKey(),
            'name' => 'Standard',
            'sku' => $product->sku.'-STD',
            'price' => $product->price,
            'is_default' => true,
            'is_active' => true,
            'stock' => 0,
        ]);

        $variant->inventory()->create([
            'quantity' => 0,
            'reserved' => 0,
            'low_stock_threshold' => 5,
        ]);

        return ApiResponse::created(new ProductDetailResource($product->fresh([
            'brand',
            'categories',
            'images',
            'variants.inventory',
        ])));
    }

    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['brand', 'primaryImage', 'defaultVariant', 'categories:id,name,slug']);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim()->toString().'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('name', 'like', $term)
                    ->orWhere('slug', 'like', $term)
                    ->orWhere('sku', 'like', $term);
            });
        }

        if ($request->filled('published')) {
            $query->where('is_published', $request->boolean('published'));
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 60);
        $rows = $query->orderByDesc('updated_at')->paginate($perPage);

        return ApiResponse::paginated($rows, ProductResource::class);
    }

    public function show(string $uuid): JsonResponse
    {
        $product = Product::query()
            ->where('uuid', $uuid)
            ->with([
                'brand',
                'categories',
                'images',
                'variants.inventory',
                'translations',
            ])
            ->firstOrFail();

        return ApiResponse::success(new ProductDetailResource($product));
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $product = Product::query()->where('uuid', $uuid)->firstOrFail();

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'compare_at_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_new' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
        ]);

        if (array_key_exists('is_published', $data) && $data['is_published'] && $product->published_at === null) {
            $data['published_at'] = now();
        }

        $product->fill($data)->save();

        if (isset($data['category_ids'])) {
            $product->categories()->sync($data['category_ids']);
        }

        return ApiResponse::success(new ProductDetailResource($product->fresh([
            'brand',
            'categories',
            'images',
            'variants.inventory',
            'translations',
        ])));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}