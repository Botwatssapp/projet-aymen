<?php

declare(strict_types=1);

namespace App\Support\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Propage un identifiant de corrélation sur toute la chaîne (logs + réponse)
 * pour pouvoir tracer une requête de bout en bout.
 */
class CorrelationId
{
    public const HEADER = 'X-Correlation-Id';

    public const CONTAINER_KEY = 'correlation_id';

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $request->header(self::HEADER);

        if (! is_string($correlationId) || ! $this->isValid($correlationId)) {
            $correlationId = (string) Str::uuid();
        }

        $request->headers->set(self::HEADER, $correlationId);
        $request->attributes->set(self::CONTAINER_KEY, $correlationId);
        app()->instance(self::CONTAINER_KEY, $correlationId);

        Log::shareContext([self::CONTAINER_KEY => $correlationId]);

        $response = $next($request);
        $response->headers->set(self::HEADER, $correlationId);

        return $response;
    }

    private function isValid(string $value): bool
    {
        return $value !== '' && strlen($value) <= 64 && preg_match('/^[A-Za-z0-9\-_.]+$/', $value) === 1;
    }
}
