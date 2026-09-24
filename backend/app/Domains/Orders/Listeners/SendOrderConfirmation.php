<?php

declare(strict_types=1);

namespace App\Domains\Orders\Listeners;

use App\Domains\Notifications\Notifications\OrderPlacedNotification;
use App\Domains\Orders\Events\OrderPlaced;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class SendOrderConfirmation implements ShouldQueue
{
    public function handle(OrderPlaced $event): void
    {
        $order = $event->order->loadMissing(['items', 'user']);

        if ($order->user !== null) {
            $order->user->notify(new OrderPlacedNotification($order));

            return;
        }

        // Commande invité : notification à la volée sur l'email de la commande.
        Notification::route('mail', $order->customer_email)
            ->notify(new OrderPlacedNotification($order));
    }
}
