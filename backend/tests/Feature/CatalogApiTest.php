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

    public function test_featured_products_endpoint_returns_list(): void
    {
        $this->getJson('/api/v1/products/featured?limit=2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => [['id', 'slug', 'name']]]);
    }

    public function test_related_products_endpoint_returns_suggestions(): void
    {
        $this->getJson('/api/v1/products/huile-argan-bio-pure/related?limit=2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data']);
    }

    public function test_products_index_accepts_request_without_price_filters(): void
    {
        $this->getJson('/api/v1/products?sort=featured&per_page=6&page=1')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_products_index_accepts_only_price_max_without_price_min(): void
    {
        $this->getJson('/api/v1/products?price_max=899')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_products_index_accepts_valid_price_min_and_max(): void
    {
        $this->getJson('/api/v1/products?price_min=50&price_max=500')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_products_index_rejects_invalid_price_range(): void
    {
        $this->getJson('/api/v1/products?price_min=500&price_max=100')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max']);
    }

    public function test_products_index_treats_empty_price_params_as_omitted(): void
    {
        $this->getJson('/api/v1/products?price_min=&price_max=')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
