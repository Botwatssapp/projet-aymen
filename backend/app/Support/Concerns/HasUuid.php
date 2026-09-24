<?php

declare(strict_types=1);

namespace App\Support\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Colonne `uuid` publique en plus de la clé primaire auto-incrémentée :
 * on expose l'UUID côté API sans perdre les performances des jointures.
 */
trait HasUuid
{
    public static function bootHasUuid(): void
    {
        static::creating(function ($model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function scopeUuid(Builder $query, string $uuid): Builder
    {
        return $query->where($this->getTable().'.uuid', $uuid);
    }
}
