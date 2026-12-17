<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domains\Payments\Models\Refund;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Preflight H2 — lecture seule avant migration {@see 2026_12_10_010000_add_refunds_one_succeeded_per_order_guard}.
 *
 * À exécuter sur la base MySQL cible **avant** `php artisan migrate` en production/staging.
 * Ne modifie aucune donnée.
 */
final class PreflightRefundSucceededDuplicatesCommand extends Command
{
    protected $signature = 'refunds:preflight-succeeded-duplicates
                            {--json : Sortie structurée JSON (CI / ops)}';

    protected $description = 'Liste les commandes ayant plusieurs remboursements succeeded (preflight migration H2, lecture seule).';

    public function handle(): int
    {
        $groups = DB::table('refunds')
            ->select('order_id', DB::raw('COUNT(*) as succeeded_count'))
            ->where('status', 'succeeded')
            ->groupBy('order_id')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('order_id')
            ->get();

        if ($groups->isEmpty()) {
            if ($this->option('json')) {
                $this->line(json_encode([
                    'status' => 'ok',
                    'affected_orders' => 0,
                    'duplicate_refunds' => 0,
                    'orders' => [],
                ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
            } else {
                $this->info('Aucun doublon succeeded par commande — migration H2 autorisée.');
            }

            return self::SUCCESS;
        }

        $orders = [];
        $duplicateRefundCount = 0;

        foreach ($groups as $group) {
            $orderId = (int) $group->order_id;
            $succeededCount = (int) $group->succeeded_count;
            $duplicateRefundCount += $succeededCount;

            $refunds = Refund::query()
                ->where('order_id', $orderId)
                ->where('status', 'succeeded')
                ->orderBy('id')
                ->get(['id', 'uuid', 'confirmed_at', 'created_at']);

            $orders[] = [
                'order_id' => $orderId,
                'succeeded_count' => $succeededCount,
                'refunds' => $refunds->map(static fn (Refund $refund): array => [
                    'id' => $refund->getKey(),
                    'uuid' => $refund->uuid,
                    'confirmed_at' => $refund->confirmed_at?->toIso8601String(),
                    'created_at' => $refund->created_at?->toIso8601String(),
                ])->all(),
            ];
        }

        $payload = [
            'status' => 'duplicates_found',
            'affected_orders' => count($orders),
            'duplicate_refunds' => $duplicateRefundCount,
            'orders' => $orders,
        ];

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        } else {
            $this->error(sprintf(
                '%d commande(s) avec plusieurs remboursements succeeded (%d lignes au total).',
                $payload['affected_orders'],
                $payload['duplicate_refunds'],
            ));
            $this->newLine();
            $this->line('Résoudre manuellement en ops avant d’exécuter la migration H2. Aucune modification automatique.');

            foreach ($orders as $order) {
                $this->line(sprintf(
                    '- order_id=%d (%d succeeded)',
                    $order['order_id'],
                    $order['succeeded_count'],
                ));
                foreach ($order['refunds'] as $refund) {
                    $this->line(sprintf(
                        '    refund id=%s uuid=%s',
                        $refund['id'],
                        $refund['uuid'],
                    ));
                }
            }
        }

        return self::FAILURE;
    }
}