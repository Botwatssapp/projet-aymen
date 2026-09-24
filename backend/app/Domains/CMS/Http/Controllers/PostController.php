<?php

declare(strict_types=1);

namespace App\Domains\CMS\Http\Controllers;

use App\Domains\CMS\Http\Resources\PostResource;
use App\Domains\CMS\Models\Post;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController
{
    public function index(Request $request): JsonResponse
    {
        $paginator = Post::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,first_name,last_name', 'tags:id,name,slug'])
            ->when($request->filled('category'), fn (Builder $q) => $q->whereHas(
                'category',
                fn (Builder $c) => $c->where('slug', $request->query('category'))
            ))
            ->when($request->filled('tag'), fn (Builder $q) => $q->whereHas(
                'tags',
                fn (Builder $t) => $t->where('slug', $request->query('tag'))
            ))
            ->when($request->filled('q'), fn (Builder $q) => $q->where(
                fn (Builder $s) => $s->where('title', 'like', '%'.$request->query('q').'%')
                    ->orWhere('excerpt', 'like', '%'.$request->query('q').'%')
            ))
            ->latest('published_at')
            ->paginate(min(max($request->integer('per_page', 12), 1), 50))
            ->withQueryString();

        return ApiResponse::paginated($paginator, PostResource::class);
    }

    public function show(string $slug): JsonResponse
    {
        $post = Post::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,first_name,last_name', 'tags:id,name,slug'])
            ->where('slug', $slug)
            ->firstOrFail();

        $post->increment('views_count');

        return ApiResponse::success(new PostResource($post));
    }
}
