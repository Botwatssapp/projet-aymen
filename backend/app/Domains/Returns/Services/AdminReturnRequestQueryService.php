<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Returns\Models\ReturnRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class AdminReturnRequestQueryService
{
    public function paginate(Request $request): LengthAwarePaginator
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 50);

        return $this->query($request)
            ->with(['items.orderItem', 'order', 'inspection', 'user:id,first_name,last_name,email'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    public function statusCounters(): array
    {
        $raw = ReturnRequest::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return $raw->mapWithKeys(fn ($count, $status) => [(string) $status => (int) $count])->all();
    }

    public function query(Request $request): Builder
    {
        $query = ReturnRequest::query();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('inspection_condition')) {
            $condition = $request->string('inspection_condition')->toString();
            $query->whereHas('inspection', fn (Builder $inspection) => $inspection->where('condition', $condition));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->string('date_to')->toString());
        }

        if ($request->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($request->string('q')->toString())).'%';
            $query->where(function (Builder $builder) use ($term): void {
                $builder
                    ->whereHas('order', fn (Builder $order) => $order->where('order_number', 'like', $term))
                    ->orWhereHas('user', function (Builder $user) use ($term): void {
                        $user->where('email', 'like', $term)
                            ->orWhere('first_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term);
                    });
            });
        }

        return $query;
    }
}