<?php

declare(strict_types=1);

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Http\Requests\ForgotPasswordRequest;
use App\Domains\Auth\Http\Requests\ResetPasswordRequest;
use App\Domains\Auth\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PasswordResetController
{
    public function __construct(private readonly AuthService $auth) {}

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $this->auth->sendResetLink($request->string('email')->toString());

        // Réponse identique que l'email existe ou non.
        return ApiResponse::message('Si un compte existe pour cet email, un lien de réinitialisation a été envoyé.');
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $this->auth->resetPassword($request->validated());

        return ApiResponse::message('Mot de passe réinitialisé. Vous pouvez vous reconnecter.');
    }
}
