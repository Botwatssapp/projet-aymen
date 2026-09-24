<?php

namespace Tests;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Une seule migration + seed pour toute la suite (SQLite :memory:).
     * Évite qu'une classe sans seed bloque le catalogue pour les suivantes.
     */
    protected bool $seed = true;

    protected string $seeder = DatabaseSeeder::class;
}
