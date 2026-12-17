<?php

declare(strict_types=1);

namespace App\Domains\Orders\Policies;

use App\Domains\Orders\Models\Order;
use App\Domains\Users\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return (int) $order->user_id === (int) $user->getKey();
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->view($user, $order) && $order->isCancellable();
    }

    public function update(User $user, Order $order): bool
    {
        return $user->isAdmin();
    }
}
