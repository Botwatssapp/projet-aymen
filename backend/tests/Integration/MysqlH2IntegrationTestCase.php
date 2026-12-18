<?php

declare(strict_types=1);

namespace Tests\Integration;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Base pour tests MySQL isolés (contrainte H2). Ne jamais cibler la base locale `aurous`.
 *
 * Exécution : AUROUS_H2_MYSQL_INTEGRATION=1 php artisan test -c phpunit.mysql-h2.xml
 */
abstract class MysqlH2IntegrationTestCase extends TestCase
{
    /** Base dédiée — doit correspondre à phpunit.mysql-h2.xml et au service CI. */
    public const ISOLATED_DATABASE = 'aurous_h2_test';

    protected function setUp(): void
    {
        parent::setUp();

        if (env('AUROUS_H2_MYSQL_INTEGRATION') !== '1') {
            $this->markTestSkipped(
                'Définir AUROUS_H2_MYSQL_INTEGRATION=1 et utiliser phpunit.mysql-h2.xml avec MySQL 8.4 isolé.',
            );
        }

        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('DB_CONNECTION doit être mysql pour ce test (pas SQLite).');
        }

        $database = (string) config('database.connections.mysql.database');

        if (in_array($database, ['aurous', 'aurous_staging'], true)) {
            $this->fail(
                'Refus explicite : les tests H2 MySQL ne doivent pas s\'exécuter sur la base « '.$database.' ».',
            );
        }

        if ($database !== self::ISOLATED_DATABASE) {
            $this->markTestSkipped(
                'DB_DATABASE attendu « '.self::ISOLATED_DATABASE.' », reçu « '.$database.' ».',
            );
        }

        if (! $this->h2GuardColumnPresent()) {
            $this->fail(
                'Colonne succeeded_order_id_guard absente après migrations — la migration H2 n\'est pas appliquée sur la base de test.',
            );
        }
    }

    private function h2GuardColumnPresent(): bool
    {
        $row = DB::selectOne(
            'SELECT COUNT(*) AS c FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?',
            ['refunds', 'succeeded_order_id_guard'],
        );

        return (int) ($row->c ?? 0) === 1;
    }
}