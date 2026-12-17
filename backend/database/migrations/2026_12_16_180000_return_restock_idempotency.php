<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotence restock : statut RESTOCKED, horodatage, unicité (demande × ligne commande).
 * Ne pas exécuter sur la base métier sans processus approuvé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('return_requests', 'restocked_at')) {
                $table->timestamp('restocked_at')->nullable()->after('received_at');
            }
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE `return_requests` MODIFY COLUMN `status` ENUM(
                    'PENDING','CANCELLED','ACCEPTED','REJECTED','IN_TRANSIT','RECEIVED','CLOSED_ELIGIBLE','RESTOCKED'
                ) NOT NULL DEFAULT 'PENDING'"
            );
        }

        if (! $this->indexExists('return_restock_events', 'return_restock_uq_request_line')) {
            Schema::table('return_restock_events', function (Blueprint $table): void {
                $table->unique(['return_request_id', 'order_item_id'], 'return_restock_uq_request_line');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('return_restock_events', 'return_restock_uq_request_line')) {
            Schema::table('return_restock_events', function (Blueprint $table): void {
                $table->dropUnique('return_restock_uq_request_line');
            });
        }

        Schema::table('return_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('return_requests', 'restocked_at')) {
                $table->dropColumn('restocked_at');
            }
        });

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE `return_requests` MODIFY COLUMN `status` ENUM(
                    'PENDING','CANCELLED','ACCEPTED','REJECTED','IN_TRANSIT','RECEIVED','CLOSED_ELIGIBLE'
                ) NOT NULL DEFAULT 'PENDING'"
            );
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            $rows = DB::select("PRAGMA index_list('{$table}')");
            foreach ($rows as $row) {
                if (($row->name ?? null) === $index) {
                    return true;
                }
            }

            return false;
        }

        $database = Schema::getConnection()->getDatabaseName();

        return DB::table('information_schema.statistics')
            ->where('table_schema', $database)
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};