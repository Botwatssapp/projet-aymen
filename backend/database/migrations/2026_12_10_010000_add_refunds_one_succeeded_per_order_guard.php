<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * H2 — Au plus un remboursement succeeded par commande (spec Phase 0 §3.1, plan §6.2).
 *
 * MySQL 8 uniquement (colonne générée VIRTUAL — STORED provoque erreur 1215 avec FK order_id sur 8.4).
 * SQLite / autres drivers : no-op
 * (les tests PHPUnit utilisent SQLite :memory: sans cette contrainte).
 *
 * Avant déploiement prod : exécuter sur la base cible
 * `php artisan refunds:preflight-succeeded-duplicates` (lecture seule).
 */
return new class extends Migration
{
    public const GENERATED_COLUMN = 'succeeded_order_id_guard';

    public const UNIQUE_INDEX = 'refunds_uq_one_succeeded_per_order';

    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        $this->assertNoDuplicateSucceededRefunds();

        if (Schema::hasColumn('refunds', self::GENERATED_COLUMN)) {
            return;
        }

        DB::statement(sprintf(
            <<<'SQL'
            ALTER TABLE `refunds`
            ADD COLUMN `%s` BIGINT UNSIGNED
                GENERATED ALWAYS AS (IF(`status` = 'succeeded', `order_id`, NULL)) VIRTUAL,
            ADD UNIQUE INDEX `%s` (`%s`)
            SQL,
            self::GENERATED_COLUMN,
            self::UNIQUE_INDEX,
            self::GENERATED_COLUMN,
        ));
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasColumn('refunds', self::GENERATED_COLUMN)) {
            return;
        }

        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropUnique(self::UNIQUE_INDEX);
            $table->dropColumn(self::GENERATED_COLUMN);
        });
    }

    private function assertNoDuplicateSucceededRefunds(): void
    {
        /** @var list<int|string> $orderIds */
        $orderIds = DB::table('refunds')
            ->select('order_id')
            ->where('status', 'succeeded')
            ->groupBy('order_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('order_id')
            ->all();

        if ($orderIds === []) {
            return;
        }

        throw new RuntimeException(sprintf(
            'Migration H2 bloquée : %d commande(s) ont plusieurs remboursements succeeded (order_id: %s). '
            .'Exécuter `php artisan refunds:preflight-succeeded-duplicates` sur la base cible avant migrate.',
            count($orderIds),
            implode(', ', array_map('strval', $orderIds)),
        ));
    }
};