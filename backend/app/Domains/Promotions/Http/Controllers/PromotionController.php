<?php

declare(strict_types=1);

namespace App\Domains\Promotions\Http\Controllers;

use App\Domains\Promotions\Models\Promotion;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PromotionController
{
    public function index(): JsonResponse
    {
        $promotions = Promotion::query()
            ->running()
            ->orderByDesc('priority')
            ->with(['products:id,uuid,name,slug', 'categories:id,name,slug'])
            ->get()
            ->map(fn (Promotion $promotion) => [
                'id' => $promotion->uuid,
                'name' => $promotion->name,
                'slug' => $promotion->slug,
                'description' => $promotion->description,
                'type' => $promotion->type,
                'value' => (float) $promotion->value,
                'ends_at' => $promotion->ends_at?->toIso8601String(),
                'products' => $promotion->products->map(fn ($p) => ['name' => $p->name, 'slug' => $p->slug])->all(),
                'categories' => $promotion->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->all(),
            ]);

        return ApiResponse::success($promotions);
    }
}
