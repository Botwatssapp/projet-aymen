<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Http\Controllers;

use App\Domains\Catalog\Http\Resources\ProductVariantResource;
use App\Domains\Catalog\Models\ProductVariant;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminInventoryController
{
    public function index(Request $request): JsonResponse
    {
        $query = ProductVariant::query()
            ->with(['product:id,uuid,name,slug', 'inventory'])
            ->where('is_active', true);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim()->toString().'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('sku', 'like', $term)
                    ->orWhereHas('product', fn ($product) => $product->where('name', 'like', $term));
            });
        }

        $perPage = min(max($request->integer('per_page', 20), 1), 60);
        $rows = $query->orderByDesc('updated_at')->paginate($perPage);

        return ApiResponse::paginated($rows, ProductVariantResource::class);
    }

    public function movements(Request $request, string $variantUuid): JsonResponse
    {
        $variant = ProductVariant::query()->where('uuid', $variantUuid)->firstOrFail();

        $rows = StockMovement::query()
            ->where('product_variant_id', $variant->getKey())
            ->latest('id')
            ->paginate(min(max($request->integer('per_page', 25), 1), 100));

        $data = $rows->getCollection()->map(fn (StockMovement $movement) => [
            'id' => $movement->uuid,
            'type' => $movement->type,
            'quantity' => $movement->quantity,
            'quantity_after' => $movement->quantity_after,
            'reason' => $movement->reason,
            'reference_type' => $movement->reference_type,
            'created_at' => $movement->created_at?->toIso8601String(),
        ])->values()->all();

        return ApiResponse::success($data, null, 200, [
            'meta' => [
                'current_page' => $rows->currentPage(),
                'per_page' => $rows->perPage(),
                'last_page' => $rows->lastPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function adjust(Request $request, string $variantUuid): JsonResponse
    {
        $payload = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $variant = ProductVariant::query()->where('uuid', $variantUuid)->firstOrFail();

        app(InventoryService::class)->adjust(
            $variant,
            (int) $payload['delta'],
            $payload['reason'],
            (int) $request->user()->getKey(),
        );

        return ApiResponse::success(
            new ProductVariantResource($variant->fresh(['inventory'])),
            'Inventaire mis à jour.',
        );
    }
}