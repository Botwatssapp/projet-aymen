<?php

declare(strict_types=1);

namespace App\Domains\Payments\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    protected $fillable = [
        'code',
        'name',
        'gateway',
        'description',
        'logo_path',
        'is_active',
        'is_default',
        'requires_redirect',
        'fee_fixed',
        'fee_percent',
        'min_amount',
        'max_amount',
        'position',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'requires_redirect' => 'boolean',
            'fee_fixed' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'config' => 'array',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function feeFor(float $amount): float
    {
        return round((float) $this->fee_fixed + ($amount * (float) $this->fee_percent / 100), 2);
    }
}
