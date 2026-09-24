<?php

declare(strict_types=1);

namespace App\Domains\CMS\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domains\CMS\Models\Post
 */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->uuid,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            // Le corps complet n'est renvoyé que sur la fiche article.
            'body' => $this->when($request->routeIs('cms.posts.show'), fn () => $this->body),
            'cover' => $this->cover_path,
            'locale' => $this->locale,
            'reading_minutes' => $this->reading_minutes,
            'views_count' => $this->views_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'category' => $this->whenLoaded('category', fn () => $this->category ? [
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null),
            'author' => $this->whenLoaded('author', fn () => $this->author?->first_name),
            'tags' => $this->whenLoaded(
                'tags',
                fn () => $this->tags->map(fn ($t) => ['name' => $t->name, 'slug' => $t->slug])->all()
            ),
            'seo' => [
                'title' => $this->seo_title ?? $this->title,
                'description' => $this->seo_description ?? $this->excerpt,
            ],
        ];
    }
}
