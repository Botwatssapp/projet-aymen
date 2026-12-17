# AUROUS — Runbook migrations staging (MySQL 8.4)

**Ne pas exécuter sur la base MySQL locale du développeur sans sauvegarde et sans environnement staging dédié.**

## Prérequis

1. Sauvegarde complète MySQL (`mysqldump`) avant toute migration.
2. PHP 8.3+, Composer, extensions Laravel requises.
3. Variables `.env` staging pointant vers la base **staging** (pas la prod locale du poste).
4. Fenêtre de maintenance si l’app est déjà exposée.

## Pré-vol H2 (lecture seule)

```bash
cd backend
php artisan refunds:preflight-succeeded-duplicates --json
```

- Exit **0** : aucun doublon `refunds.status = succeeded` par `order_id`.
- Exit **1** : corriger les données manuellement (process métier + finance) **avant** la migration H2.

## Ordre des migrations critiques (refunds / returns V1)

Vérifier que les fichiers suivants sont présents et **non modifiés rétroactivement** s’ils sont déjà appliqués en staging :

1. `2026_12_09_200000_align_refunds_returns_schema.php` (si présent dans l’historique)
2. `2026_12_09_200100_create_returns_refunds_v1_tables.php`
3. `2026_12_10_010000_add_refunds_one_succeeded_per_order_guard.php` (**MySQL uniquement** — no-op sur SQLite)

## Commandes staging (exemple)

```bash
cd backend
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

## Validation post-migration

1. `php artisan refunds:preflight-succeeded-duplicates` → exit 0.
2. Sur MySQL : vérifier colonne `refunds.succeeded_order_id_guard` et index `refunds_uq_one_succeeded_per_order`.
3. Smoke API admin (token staging) : liste commandes, pré-remboursement refusé sans permission.
4. **Ne pas** lancer `migrate:fresh`, `db:wipe`, ni seeders destructifs sur des données métier.

## Rollback

- La migration H2 supprime l’index et la colonne générée au `down()`.
- Rollback des tables returns/refunds V1 uniquement si **aucune** donnée métier n’a été créée ; sinon restauration depuis sauvegarde.

## Non vérifié dans ce dépôt

- Application effective sur MySQL projet local : **interdite** par politique de sécurité launch.
- Validation PSP sandbox : hors scope migrations.