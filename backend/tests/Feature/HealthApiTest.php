<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class HealthApiTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.api_version', 'v1')
            ->assertJsonStructure([
                'success',
                'data' => [
                    'status',
                    'checks' => ['database', 'cache'],
                ],
            ]);
    }

    public function test_laravel_up_route_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
