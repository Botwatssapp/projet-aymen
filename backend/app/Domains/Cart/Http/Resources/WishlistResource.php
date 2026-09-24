<?php

declare(strict_types=1);

namespace App\Domains\Cart\Http\Resources;

use App\Domains\Catalog\Http\Resources\ProductResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Cart\Models\Wishlist
 */
class WishlistResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'name' => $this->name,
            'is_public' => $this->is_public,
            'items_count' => $this->whenLoaded('items', fn () => $this->items->count()),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->getKey(),
                'note' => $item->note,
                'added_at' => $item->created_at?->toIso8601String(),
                'product' => $item->product ? new ProductResource($item->product) : null,
                'variant_id' => $item->variant?->uuid,
            ])->all()),
        ];
    }
}
