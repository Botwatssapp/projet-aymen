<?php

declare(strict_types=1);

namespace App\Domains\CMS\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class ContactController
{
    public function store(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        Log::info('contact.message.received', [
            'email' => $payload['email'],
            'subject' => $payload['subject'],
            'ip' => $request->ip(),
        ]);

        return ApiResponse::success(
            ['received' => true],
            'Votre message a bien été enregistré. Notre équipe vous répondra dans les meilleurs délais.',
        );
    }

    public function newsletter(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        Log::info('newsletter.opt_in.request', [
            'email' => $payload['email'],
            'ip' => $request->ip(),
        ]);

        return ApiResponse::success(
            ['subscribed' => true],
            'Merci. Votre inscription à la newsletter est enregistrée.',
        );
    }
}