<?php

declare(strict_types=1);

namespace App\Domains\Users\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $fillable = [
        'user_id',
        'birth_date',
        'gender',
        'avatar_path',
        'skin_type',
        'hair_type',
        'newsletter_opt_in',
        'marketing_opt_in',
        'preferences',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'newsletter_opt_in' => 'boolean',
            'marketing_opt_in' => 'boolean',
            'preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
