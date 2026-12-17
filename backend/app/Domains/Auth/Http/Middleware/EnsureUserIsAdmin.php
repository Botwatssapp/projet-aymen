<?php

declare(strict_types=1);

namespace App\Domains\Auth\Http\Middleware;

use App\Domains\Users\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accès réservé au rôle unique « admin » (modèle administratif simplifié).
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return ApiResponse::error('Authentification requise.', 401, [], 'UNAUTHENTICATED');
        }

        $user->loadMissing('roles');

        if (! $user->isAdmin()) {
            return ApiResponse::error('Accès réservé aux administrateurs.', 403, [], 'FORBIDDEN');
        }

        return $next($request);
    }
}