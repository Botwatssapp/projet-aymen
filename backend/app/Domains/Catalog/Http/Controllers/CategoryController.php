<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Resources\CategoryResource;
use App\Domains\Catalog\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::query()->active()->orderBy('position')->withCount('products');

        // ?tree=1 renvoie uniquement les racines avec leurs enfants imbriqués.
        if ($request->boolean('tree', true)) {
            $query->roots()->with(['children' => fn ($q) => $q->active()->withCount('products')]);
        }

        return ApiResponse::success(CategoryResource::collection($query->get()));
    }

    public function show(string $slug): JsonResponse
    {
        $category = Category::query()
            ->active()
            ->with(['parent:id,name,slug', 'children' => fn ($q) => $q->active()->withCount('products')])
            ->withCount('products')
            ->where('slug', $slug)
            ->firstOrFail();

        return ApiResponse::success(new CategoryResource($category));
    }
}
