<?php

declare(strict_types=1);

namespace App\Domains\Returns\Services;

use App\Domains\Returns\Models\ReturnRequest;
use App\Domains\Users\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class ReturnNotificationService
{
    public function notifyCustomer(ReturnRequest $request, string $event, ?string $detail = null): void
    {
        $request->loadMissing('order', 'user');
        $email = $request->order?->customer_email ?? $request->user?->email;

        Log::info('returns.notification', [
            'event' => $event,
            'return_request_id' => $request->getKey(),
            'order_id' => $request->order_id,
            'user_id' => $request->user_id,
            'detail' => $detail,
        ]);

        if ($email === null || ! config('mail.default')) {
            return;
        }

        try {
            Mail::raw(
                "Mise à jour de votre retour AUROUS ({$event}). ".$detail,
                static fn ($message) => $message->to($email)->subject('Retour commande AUROUS — '.$event),
            );
        } catch (\Throwable $e) {
            Log::warning('returns.notification.mail_failed', ['error' => $e->getMessage()]);
        }
    }

    public function notifyStaff(User $staff, string $subject, string $body): void
    {
        Log::info('returns.staff.notification', [
            'staff_id' => $staff->getKey(),
            'subject' => $subject,
        ]);

        if (! config('mail.default')) {
            return;
        }

        try {
            Mail::raw($body, static fn ($message) => $message->to($staff->email)->subject($subject));
        } catch (\Throwable $e) {
            Log::warning('returns.staff.notification.mail_failed', ['error' => $e->getMessage()]);
        }
    }
}