# AUROUS — Runbook migrations MySQL (dev local & staging serveur)

## Développement local

**Une** instance MySQL (`docker compose up -d mysql`), base **`aurous`**, port **3306**.

1. Sauvegarde optionnelle si données non jetables (`mysqldump`).
2. `cd backend` — variables dans `backend/.env` (voir `backend/.env.example`).
3. Pré-vol H2 (recommandé si la base contient déjà des refunds) :

```bash
php artisan refunds:preflight-succeeded-duplicates --json
```

4. Migrations et seed :

```bash
php artisan migrate --force
php artisan db:seed
```

5. Validation : `php artisan migrate:status` (aucune Pending), tables `return_requests` / `refunds.succeeded_order_id_guard` présentes.

**Ne pas utiliser** `docker compose down -v` sur le volume MySQL sans intention explicite de tout effacer.

## Staging / production (serveur distant)

Pour l’environnement **staging** déployé via CI (`.github/workflows/deploy.yml`) :

1. Sauvegarde complète MySQL avant migration.
2. Fenêtre de maintenance si l’app est exposée.
3. Même pré-vol H2 et ordre des migrations critiques :
   - `2026_12_09_200000_extend_refunds_table_for_v1`
   - `2026_12_09_200100_create_returns_refunds_v1_tables`
   - `2026_12_10_010000_add_refunds_one_succeeded_per_order_guard` (MySQL — VIRTUAL sur 8.4+)
   - `2026_12_16_180000_return_restock_idempotency`
4. `php artisan migrate --force` sur l’hôte cible avec `.env` du serveur staging — **pas** le MySQL Docker du poste de dev.

## Rollback

- H2 : `down()` supprime l’index et la colonne générée.
- Tables returns/refunds v1 : rollback seulement sans données métier ; sinon restauration depuis sauvegarde.