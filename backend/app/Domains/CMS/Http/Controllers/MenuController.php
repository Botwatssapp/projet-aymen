<?php

declare(strict_types=1);

namespace App\Domains\CMS\Http\Controllers;

use App\Domains\CMS\Models\Menu;
use App\Domains\CMS\Models\MenuItem;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class MenuController
{
    public function show(string $slug): JsonResponse
    {
        $menu = Menu::query()
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->where('is_active', true)->with('children')])
            ->where('slug', $slug)
            ->firstOrFail();

        return ApiResponse::success([
            'name' => $menu->name,
            'slug' => $menu->slug,
            'location' => $menu->location,
            'items' => $menu->items->map(fn (MenuItem $item) => $this->serialize($item))->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(MenuItem $item): array
    {
        return [
            'label' => $item->label,
            'type' => $item->type,
            'url' => $item->url,
            'opens_new_tab' => $item->opens_new_tab,
            'children' => $item->children
                ->where('is_active', true)
                ->map(fn (MenuItem $child) => $this->serialize($child))
                ->values()
                ->all(),
        ];
    }
}
