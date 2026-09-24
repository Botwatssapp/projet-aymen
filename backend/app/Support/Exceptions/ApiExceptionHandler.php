<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Centralise le rendu JSON des exceptions pour le préfixe api/*.
 */
final class ApiExceptionHandler
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return self::toResponse($e);
        });
    }

    private static function toResponse(Throwable $e): \Illuminate\Http\JsonResponse
    {
        return match (true) {
            $e instanceof ValidationException => ApiResponse::error(
                'Les données fournies sont invalides.',
                422,
                $e->errors(),
                'VALIDATION_FAILED',
            ),

            $e instanceof DomainException => ApiResponse::error(
                $e->getMessage(),
                $e->status(),
                $e->errors(),
                $e->errorCode(),
            ),

            $e instanceof AuthenticationException => ApiResponse::error(
                'Authentification requise.',
                401,
                [],
                'UNAUTHENTICATED',
            ),

            $e instanceof AuthorizationException => ApiResponse::error(
                $e->getMessage() !== '' ? $e->getMessage() : 'Action non autorisée.',
                403,
                [],
                'FORBIDDEN',
            ),

            $e instanceof ModelNotFoundException => ApiResponse::error(
                'Ressource introuvable.',
                404,
                [],
                'NOT_FOUND',
            ),

            $e instanceof NotFoundHttpException => ApiResponse::error(
                'Endpoint introuvable.',
                404,
                [],
                'ENDPOINT_NOT_FOUND',
            ),

            $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                'Méthode HTTP non autorisée.',
                405,
                [],
                'METHOD_NOT_ALLOWED',
            ),

            $e instanceof TooManyRequestsHttpException => ApiResponse::error(
                'Trop de requêtes, merci de patienter.',
                429,
                [],
                'TOO_MANY_REQUESTS',
            ),

            $e instanceof HttpExceptionInterface => ApiResponse::error(
                $e->getMessage() !== '' ? $e->getMessage() : 'Requête invalide.',
                $e->getStatusCode(),
                [],
                'HTTP_ERROR',
            ),

            default => ApiResponse::error(
                config('app.debug') ? $e->getMessage() : 'Une erreur interne est survenue.',
                500,
                config('app.debug') ? [
                    'exception' => $e::class,
                    'file' => $e->getFile().':'.$e->getLine(),
                ] : [],
                'SERVER_ERROR',
            ),
        };
    }
}
