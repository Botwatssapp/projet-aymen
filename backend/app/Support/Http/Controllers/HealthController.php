<?php

declare(strict_types=1);

namespace App\Support\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check(fn () => DB::connection()->getPdo() !== null),
            'cache' => $this->check(function (): bool {
                Cache::put('health:ping', 1, 5);

                return Cache::get('health:ping') === 1;
            }),
        ];

        $healthy = ! in_array('down', $checks, true);

        return ApiResponse::success([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'environment' => config('app.env'),
            'api_version' => 'v1',
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ], $healthy ? 'Service opérationnel.' : 'Service dégradé.', $healthy ? 200 : 503);
    }

    private function check(callable $probe): string
    {
        try {
            return $probe() ? 'up' : 'down';
        } catch (Throwable) {
            return 'down';
        }
    }
}
