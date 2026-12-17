<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Models\Category;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminCategoryController
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::query()->orderBy('position');

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $rows = $query->get(['id', 'name', 'slug', 'position', 'is_active'])->map(fn (Category $c) => [
            'id' => $c->getKey(),
            'name' => $c->name,
            'slug' => $c->slug,
            'position' => $c->position,
            'is_active' => (bool) $c->is_active,
        ])->values();

        return ApiResponse::success($rows);
    }
}