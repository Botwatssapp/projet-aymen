<?php

declare(strict_types=1);

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Models\AnalyticsEvent;
use App\Domains\Users\Models\User;
use App\Support\Http\Middleware\CorrelationId;
use Illuminate\Http\Request;

class AnalyticsService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function track(array $data, Request $request, ?User $user = null): AnalyticsEvent
    {
        return AnalyticsEvent::create([
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'user_id' => $user?->getKey(),
            'session_id' => $data['session_id'] ?? null,
            'correlation_id' => $request->header(CorrelationId::HEADER),
            'url' => $data['url'] ?? null,
            'referrer' => $data['referrer'] ?? $request->headers->get('referer'),
            // IP anonymisée : dernier octet masqué (RGPD).
            'ip_address' => $this->anonymizeIp($request->ip()),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'properties' => $this->sanitizeProperties($data['properties'] ?? null),
            'occurred_at' => $data['occurred_at'] ?? now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $properties
     * @return array<string, string>|null
     */
    private function sanitizeProperties(?array $properties): ?array
    {
        if ($properties === null || $properties === []) {
            return null;
        }

        $maxLen = (int) config('aurous.analytics.max_property_length', 500);
        $clean = [];

        foreach ($properties as $key => $value) {
            if (! is_string($key) || strlen($key) > 64) {
                continue;
            }

            if (is_scalar($value) || $value === null) {
                $stringValue = substr((string) $value, 0, $maxLen);
                $clean[$key] = $stringValue;
            }
        }

        return $clean === [] ? null : $clean;
    }

    private function anonymizeIp(?string $ip): ?string
    {
        if ($ip === null) {
            return null;
        }

        if (str_contains($ip, ':')) {
            $parts = explode(':', $ip);

            return implode(':', array_slice($parts, 0, 4)).'::';
        }

        $parts = explode('.', $ip);

        if (count($parts) !== 4) {
            return $ip;
        }

        $parts[3] = '0';

        return implode('.', $parts);
    }
}
