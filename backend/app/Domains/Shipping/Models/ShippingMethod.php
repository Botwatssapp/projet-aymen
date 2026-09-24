<?php

declare(strict_types=1);

namespace App\Domains\Shipping\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    protected $fillable = [
        'shipping_zone_id',
        'code',
        'name',
        'description',
        'carrier',
        'type',
        'base_cost',
        'cost_per_kg',
        'free_above',
        'min_days',
        'max_days',
        'is_active',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'base_cost' => 'decimal:2',
            'cost_per_kg' => 'decimal:2',
            'free_above' => 'decimal:2',
            'min_days' => 'integer',
            'max_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Calcule le coût de livraison pour un panier donné.
     */
    public function costFor(float $cartTotal, float $weightKg = 0): float
    {
        if ($this->type === 'free' || $this->type === 'pickup') {
            return 0.0;
        }

        if ($this->free_above !== null && $cartTotal >= (float) $this->free_above) {
            return 0.0;
        }

        $cost = (float) $this->base_cost;

        if ($this->type === 'weight') {
            $cost += $weightKg * (float) $this->cost_per_kg;
        }

        return round($cost, 2);
    }
}
