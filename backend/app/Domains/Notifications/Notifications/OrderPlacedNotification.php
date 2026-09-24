<?php

declare(strict_types=1);

namespace App\Domains\Notifications\Notifications;

use App\Domains\Orders\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Order $order) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim((string) config('app.frontend_url'), '/').'/commandes/'.$this->order->uuid;

        $message = (new MailMessage)
            ->subject('AUROUS — Confirmation de commande '.$this->order->order_number)
            ->greeting('Merci pour votre commande !')
            ->line('Votre commande '.$this->order->order_number.' a bien été enregistrée.');

        foreach ($this->order->items as $item) {
            $message->line(sprintf(
                '• %s%s × %d — %s %s',
                $item->name,
                $item->variant_label !== null ? ' ('.$item->variant_label.')' : '',
                $item->quantity,
                number_format((float) $item->line_total, 2),
                $this->order->currency,
            ));
        }

        return $message
            ->line('Total : '.number_format((float) $this->order->grand_total, 2).' '.$this->order->currency)
            ->action('Suivre ma commande', $url)
            ->salutation("L'équipe AUROUS");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->uuid,
            'order_number' => $this->order->order_number,
            'grand_total' => (float) $this->order->grand_total,
            'currency' => $this->order->currency,
            'status' => $this->order->status->value,
        ];
    }
}
