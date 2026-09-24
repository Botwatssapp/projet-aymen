<?php

declare(strict_types=1);

namespace App\Domains\Shipping\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingZone extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'country_codes',
        'is_active',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'country_codes' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class)->orderBy('position');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function covers(string $countryCode): bool
    {
        return in_array(strtoupper($countryCode), array_map('strtoupper', $this->country_codes ?? []), true);
    }
}
