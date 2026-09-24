<?php

declare(strict_types=1);

namespace App\Domains\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $token,
        private readonly string $email,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Le lien pointe vers le front (SPA), pas vers une route Blade.
        $url = rtrim((string) config('app.frontend_url'), '/')
            .'/reinitialiser-mot-de-passe?token='.$this->token
            .'&email='.urlencode($this->email);

        $minutes = config('auth.passwords.users.expire', 60);

        return (new MailMessage)
            ->subject('AUROUS — Réinitialisation de votre mot de passe')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé la réinitialisation de votre mot de passe.')
            ->action('Choisir un nouveau mot de passe', $url)
            ->line("Ce lien expire dans {$minutes} minutes.")
            ->line("Si vous n'êtes pas à l'origine de cette demande, aucune action n'est nécessaire.")
            ->salutation("L'équipe AUROUS");
    }
}
