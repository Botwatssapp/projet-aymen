<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class SecurityAnalyticsTest extends TestCase
{
    public function test_analytics_rejects_unknown_event_name(): void
    {
        $this->postJson('/api/v1/analytics/events', [
            'name' => 'not_allowed_event',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_analytics_rejects_sensitive_payload_fields(): void
    {
        $this->postJson('/api/v1/analytics/events', [
            'name' => 'page_view',
            'card_number' => '4111111111111111',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['card_number']);
    }

    public function test_analytics_accepts_valid_page_view(): void
    {
        $this->postJson('/api/v1/analytics/events', [
            'name' => 'page_view',
            'url' => 'https://aurous.test/boutique',
            'properties' => [
                'locale' => 'fr',
            ],
        ])->assertCreated()
            ->assertJsonPath('success', true);
    }
}