<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    public function test_products_index_returns_seeded_catalog(): void
    {
        $response = $this->getJson('/api/v1/products');

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data',
                'meta' => [
                    'current_page',
                    'per_page',
                ],
            ]);

        $this->assertNotEmpty($response->json('data'));
    }

    public function test_product_can_be_fetched_by_slug(): void
    {
        $this->getJson('/api/v1/products/huile-argan-bio-pure')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.slug', 'huile-argan-bio-pure');
    }
}
