<?php

use App\Domains\Auth\Http\Middleware\EnsureUserCanAccessBackoffice;
use App\Domains\Auth\Http\Middleware\EnsureUserHasPermission;
use App\Domains\Auth\Http\Middleware\EnsureUserHasRole;
use App\Domains\Auth\Http\Middleware\EnsureUserIsAdmin;
use App\Support\Exceptions\ApiExceptionHandler;
use App\Support\Http\Middleware\CorrelationId;
use App\Support\Http\Middleware\ForceJsonResponse;
use App\Support\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Gateway API : corrélation, JSON forcé, en-têtes de sécurité.
        $middleware->api(prepend: [
            ForceJsonResponse::class,
            CorrelationId::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasPermission::class,
            'admin' => EnsureUserIsAdmin::class,
            'admin.panel' => EnsureUserCanAccessBackoffice::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        ApiExceptionHandler::register($exceptions);
    })->create();
