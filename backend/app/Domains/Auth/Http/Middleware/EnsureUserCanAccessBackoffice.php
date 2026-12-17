<?php

declare(strict_types=1);

namespace App\Domains\Auth\Http\Middleware;

use App\Domains\Users\Models\User;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accès back-office : administrateur ou gestionnaire avec au moins une permission explicite.
 * Les comptes client uniquement sont refusés.
 */
class EnsureUserCanAccessBackoffice
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return ApiResponse::error('Authentification requise.', 401, [], 'UNAUTHENTICATED');
        }

        $user->loadMissing('roles.permissions');

        if ($user->canAccessBackoffice()) {
            return $next($request);
        }

        return ApiResponse::error('Accès réservé au back-office.', 403, [], 'FORBIDDEN');
    }
}