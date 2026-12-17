<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Gateway API : charge automatiquement les fichiers de routes de chaque domaine
 * (app/Domains/<Domain>/Routes/*.php) sous le préfixe api/v1 et déclare les
 * limiteurs de débit utilisés par les domaines.
 */
class DomainServiceProvider extends ServiceProvider
{
    public const API_PREFIX = 'api/v1';

    public function register(): void
    {
        foreach ($this->domainProviders() as $provider) {
            $this->app->register($provider);
        }
    }

    public function boot(): void
    {
        $this->configureRateLimiters();
        $this->loadDomainRoutes();
    }

    private function loadDomainRoutes(): void
    {
        Route::middleware('api')
            ->prefix(self::API_PREFIX)
            ->group(function (): void {
                foreach ($this->domainRouteFiles() as $file) {
                    require $file;
                }
            });
    }

    /**
     * @return list<string>
     */
    private function domainRouteFiles(): array
    {
        $files = glob(app_path('Domains/*/Routes/*.php')) ?: [];

        sort($files);

        return $files;
    }

    /**
     * Providers optionnels par domaine : chargés uniquement s'ils existent.
     *
     * @return list<class-string<ServiceProvider>>
     */
    private function domainProviders(): array
    {
        $providers = [];

        foreach (glob(app_path('Domains/*/Providers/*ServiceProvider.php')) ?: [] as $file) {
            $relative = str_replace([app_path().DIRECTORY_SEPARATOR, '.php'], '', $file);
            $class = 'App\\'.str_replace(['/', '\\'], '\\', $relative);

            if (class_exists($class)) {
                $providers[] = $class;
            }
        }

        return $providers;
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        // Endpoints sensibles (login, register, reset) : quota plus serré.
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(10)->by($request->ip()),
            Limit::perMinute(5)->by((string) $request->input('email')),
        ]);

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(20)
            ->by($request->user()?->getAuthIdentifier() ?? $request->ip()));

        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));

        RateLimiter::for('analytics', fn (Request $request) => Limit::perMinute(60)->by(
            $request->user()?->getAuthIdentifier() ?? $request->ip()
        ));

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(8)->by($request->ip()));
    }
}
