<?php

declare(strict_types=1);

namespace App\Domains\Analytics\Models;

use App\Domains\Users\Models\User;
use App\Support\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsEvent extends Model
{
    use HasUuid;

    protected $fillable = [
        'name',
        'category',
        'user_id',
        'session_id',
        'correlation_id',
        'url',
        'referrer',
        'ip_address',
        'user_agent',
        'properties',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
