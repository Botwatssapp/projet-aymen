<?php

declare(strict_types=1);

namespace App\Domains\Returns\Models;

use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnAppeal extends Model
{
    protected $fillable = [
        'return_request_id',
        'user_id',
        'body',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
        'decision_comment',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}