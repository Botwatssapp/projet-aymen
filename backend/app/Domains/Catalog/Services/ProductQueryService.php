<?php

declare(strict_types=1);

namespace App\Domains\Catalog\Services;

use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductQueryService
{
    /**
     * Tris exposés à l'API => expression SQL correspondante.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const SORTS = [
        'newest' => ['published_at', 'desc'],
        'oldest' => ['published_at', 'asc'],
        'price_asc' => ['price', 'asc'],
        'price_desc' => ['price', 'desc'],
        'name_asc' => ['name', 'asc'],
        'name_desc' => ['name', 'desc'],
        'rating' => ['rating_avg', 'desc'],
        'popularity' => ['reviews_count', 'desc'],
        'featured' => ['is_featured', 'desc'],
    ];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = min(max((int) ($filters['per_page'] ?? 20), 1), 60);

        return $this->query($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function query(array $filters): Builder
    {
        $query = Product::query()
            ->published()
            ->with(['brand', 'primaryImage', 'defaultVariant', 'categories:id,name,slug']);

        $this->applySearch($query, $filters);
        $this->applyCategory($query, $filters);
        $this->applyBrand($query, $filters);
        $this->applyPrice($query, $filters);
        $this->applyFlags($query, $filters);
        $this->applySort($query, $filters);

        return $query;
    }

    public function findBySlug(string $slug): Product
    {
        return Product::query()
            ->published()
            ->with([
                'brand',
                'categories:id,name,slug',
                'images',
                'variants.inventory',
                'attributeValues.attribute',
                'attributeValues.value',
                'translations',
            ])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applySearch(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        $query->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('sku', 'like', $like)
                ->orWhere('ingredients', 'like', $like);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyCategory(Builder $query, array $filters): void
    {
        $slug = $filters['category'] ?? null;

        if (! is_string($slug) || $slug === '') {
            return;
        }

        $category = Category::query()->active()->where('slug', $slug)->first();

        if ($category === null) {
            // Catégorie inconnue : on renvoie un résultat vide plutôt qu'une 404.
            $query->whereRaw('1 = 0');

            return;
        }

        // Inclut les produits rattachés aux sous-catégories.
        $ids = $category->descendantIds();

        $query->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $ids));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyBrand(Builder $query, array $filters): void
    {
        $brands = $filters['brand'] ?? null;

        if ($brands === null || $brands === '') {
            return;
        }

        $slugs = is_array($brands) ? $brands : explode(',', (string) $brands);

        $query->whereHas('brand', fn (Builder $q) => $q->whereIn('slug', $slugs));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyPrice(Builder $query, array $filters): void
    {
        if (isset($filters['price_min']) && $filters['price_min'] !== null) {
            $query->where('price', '>=', (float) $filters['price_min']);
        }

        if (isset($filters['price_max']) && $filters['price_max'] !== null) {
            $query->where('price', '<=', (float) $filters['price_max']);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFlags(Builder $query, array $filters): void
    {
        if (filter_var($filters['in_stock'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
            $query->inStock();
        }

        if (filter_var($filters['featured'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
            $query->featured();
        }

        if (filter_var($filters['on_sale'] ?? null, FILTER_VALIDATE_BOOLEAN)) {
            $query->whereNotNull('compare_at_price')->whereColumn('compare_at_price', '>', 'price');
        }

        if (isset($filters['min_rating'])) {
            $query->where('rating_avg', '>=', (float) $filters['min_rating']);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applySort(Builder $query, array $filters): void
    {
        $sort = (string) ($filters['sort'] ?? 'newest');

        [$column, $direction] = self::SORTS[$sort] ?? self::SORTS['newest'];

        $query->orderBy($column, $direction)->orderBy('id', 'desc');
    }

    /**
     * Bornes de prix du catalogue publié : utilisé par le slider de filtre.
     *
     * @return array{min: float, max: float}
     */
    public function priceRange(): array
    {
        $row = Product::query()->published()
            ->selectRaw('MIN(price) as min_price, MAX(price) as max_price')
            ->first();

        return [
            'min' => (float) ($row?->min_price ?? 0),
            'max' => (float) ($row?->max_price ?? 0),
        ];
    }

    /**
     * Produits mis en avant pour la vitrine.
     */
    public function featured(int $limit = 3): Collection
    {
        $limit = min(max($limit, 1), 12);

        return Product::query()
            ->published()
            ->featured()
            ->with(['brand', 'primaryImage', 'defaultVariant', 'categories:id,name,slug'])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Suggestions basées sur les catégories du produit courant.
     */
    public function related(Product $product, int $limit = 4): Collection
    {
        $limit = min(max($limit, 1), 12);
        $categoryIds = $product->relationLoaded('categories')
            ? $product->categories->pluck('id')
            : $product->categories()->pluck('categories.id');

        $query = Product::query()
            ->published()
            ->whereKeyNot($product->getKey())
            ->with(['brand', 'primaryImage', 'defaultVariant', 'categories:id,name,slug']);

        if ($categoryIds->isNotEmpty()) {
            $query->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds));
        }

        return $query->orderByDesc('rating_avg')->orderByDesc('reviews_count')->limit($limit)->get();
    }
}
