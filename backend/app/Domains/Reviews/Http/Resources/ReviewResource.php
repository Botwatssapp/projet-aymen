<?php

declare(strict_types=1);

namespace App\Domains\Reviews\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\Reviews\Models\Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'rating' => $this->rating,
            'title' => $this->title,
            'body' => $this->body,
            'author' => $this->author_name ?? $this->whenLoaded('user', fn () => $this->user?->first_name),
            'is_verified_purchase' => $this->is_verified_purchase,
            'status' => $this->status,
            'helpful_count' => $this->helpful_count,
            'images' => $this->whenLoaded('images', fn () => $this->images->pluck('path')->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
