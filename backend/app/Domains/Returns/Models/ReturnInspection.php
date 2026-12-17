<?php

declare(strict_types=1);

namespace App\Domains\Returns\Models;

use App\Domains\Returns\Enums\ReturnInspectionCondition;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnInspection extends Model
{
    protected $fillable = [
        'return_request_id',
        'condition',
        'notes',
        'inspected_by_user_id',
        'inspected_at',
    ];

    protected function casts(): array
    {
        return [
            'condition' => ReturnInspectionCondition::class,
            'inspected_at' => 'datetime',
        ];
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by_user_id');
    }
}