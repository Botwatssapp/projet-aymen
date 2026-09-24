<?php

declare(strict_types=1);

namespace App\Domains\CMS\Http\Controllers;

use App\Domains\CMS\Models\Page;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PageController
{
    public function show(string $slug): JsonResponse
    {
        $page = Page::query()->published()->where('slug', $slug)->firstOrFail();

        return ApiResponse::success([
            'id' => $page->uuid,
            'title' => $page->title,
            'slug' => $page->slug,
            'body' => $page->body,
            'locale' => $page->locale,
            'template' => $page->template,
            'seo' => [
                'title' => $page->seo_title ?? $page->title,
                'description' => $page->seo_description,
            ],
            'published_at' => $page->published_at?->toIso8601String(),
        ]);
    }
}
