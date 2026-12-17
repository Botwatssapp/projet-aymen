<?php

declare(strict_types=1);

namespace App\Domains\Reviews\Policies;

use App\Domains\Reviews\Models\Review;
use App\Domains\Users\Models\User;

class ReviewPolicy
{
    public function update(User $user, Review $review): bool
    {
        return $review->user_id === $user->getKey() || $user->isAdmin();
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->update($user, $review);
    }

    public function moderate(User $user): bool
    {
        return $user->hasPermission('reviews.moderate');
    }
}
