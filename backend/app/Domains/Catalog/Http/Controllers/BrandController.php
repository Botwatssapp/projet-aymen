<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Resources\BrandResource;
use App\Domains\Catalog\Models\Brand;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class BrandController
{
    public function index(): JsonResponse
    {
        $brands = Brand::query()->active()->orderBy('position')->withCount('products')->get();

        return ApiResponse::success(BrandResource::collection($brands));
    }

    public function show(string $slug): JsonResponse
    {
        $brand = Brand::query()->active()->withCount('products')->where('slug', $slug)->firstOrFail();

        return ApiResponse::success(new BrandResource($brand));
    }
}
