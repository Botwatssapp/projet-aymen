<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class StorefrontPolicyTest extends TestCase
{
    public function test_public_policies_expose_operational_return_window(): void
    {
        $this->getJson('/api/v1/storefront/policies')
            ->assertOk()
            ->assertJsonPath('data.returns.operational_window_days', 7)
            ->assertJsonPath('data.returns.legal_notice', 'LEGAL_APPROVAL_REQUIRED');
    }
}