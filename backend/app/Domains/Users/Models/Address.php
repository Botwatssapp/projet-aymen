<?php

declare(strict_types=1);

namespace App\Domains\Users\Models;

use App\Support\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Address extends Model
{
    use HasUuid;
    use SoftDeletes;

    protected $table = 'addresses';

    protected $fillable = [
        'user_id',
        'type',
        'label',
        'first_name',
        'last_name',
        'company',
        'phone',
        'line1',
        'line2',
        'city_id',
        'city',
        'region',
        'postal_code',
        'country_id',
        'country_code',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cityRef(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function scopeShipping(Builder $query): Builder
    {
        return $query->whereIn('type', ['shipping', 'both']);
    }

    public function scopeBilling(Builder $query): Builder
    {
        return $query->whereIn('type', ['billing', 'both']);
    }

    /**
     * Snapshot utilisé pour figer l'adresse sur une commande.
     *
     * @return array<string, string|null>
     */
    public function toSnapshot(): array
    {
        return [
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'company' => $this->company,
            'phone' => $this->phone,
            'line1' => $this->line1,
            'line2' => $this->line2,
            'city' => $this->city ?? $this->cityRef?->name ?? '',
            'region' => $this->region,
            'postal_code' => $this->postal_code,
            'country_code' => $this->country_code,
        ];
    }
}
