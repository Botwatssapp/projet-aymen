# AUROUS — MySQL local & staging distant

**Dernière mise à jour :** 2026-12-18

## Développement local (poste)

- **Un seul** conteneur MySQL : service `mysql` dans `docker-compose.yml`.
- **Port :** `3306` — base **`aurous`**, volume Docker `projetaymen_mysql_data`.
- **Laravel :** `backend/.env` → `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=aurous`.
- **Supprimé :** second MySQL local (`docker-compose.staging.yml`, port 3307, `aurous_staging`).

## Staging distant

- Le déploiement **staging** (environnement hébergé) reste défini par **`.github/workflows/deploy.yml`** — hors conteneur MySQL local.
- Les migrations refunds/returns v1 et la garde H2 doivent être validées sur l’instance MySQL **du serveur staging** selon `docs/STAGING_MIGRATION_RUNBOOK.md`.

## H2 MySQL (colonne générée)

- Migration `2026_12_10_010000_add_refunds_one_succeeded_per_order_guard` : colonne **`succeeded_order_id_guard`** en **VIRTUAL** (MySQL 8.4 — `STORED` provoquait l’erreur 1215 avec FK `order_id`).
- Vérifier après migrate : index unique `refunds_uq_one_succeeded_per_order`.

## Commandes de vérification locale

```bash
docker compose up -d mysql
cd backend
php artisan migrate --force
php artisan db:seed
php artisan refunds:preflight-succeeded-duplicates --json
```