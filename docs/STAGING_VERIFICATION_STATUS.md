# Phase 14 / P0-B — Statut vérification MySQL staging

**Dernière mise à jour :** 2026-12-16

## Configuration ajoutée (dépôt)

- `docker-compose.staging.yml` — service `mysql-staging`, base `aurous_staging`, volume **`aurous_mysql_staging_data`** (pas `mysql_data`).
- `backend/.env.staging.example` — cible `127.0.0.1:3307`.

## Exécution

- **Tentative `docker compose -f docker-compose.staging.yml up -d` :** échec — daemon Docker indisponible sur la machine (`dockerDesktopLinuxEngine` introuvable).
- **Aucune migration** exécutée sur MySQL (ni `aurous`, ni staging).
- **Base métier `aurous` / volume `mysql_data` :** non touchés.

## H2 MySQL

- **Non vérifié** sur MySQL réel (staging non démarré).
- Comportement applicatif + unicité logique couverts par tests SQLite ; test PHPUnit H2 sur colonne générée toujours **skipped** sans MySQL.

## Pour débloquer

1. Démarrer Docker Desktop.
2. `docker compose -f docker-compose.staging.yml up -d`
3. Vérifier connexion : hôte `127.0.0.1`, port `3307`, base `aurous_staging`.
4. `cd backend` avec variables `.env.staging.example`.
5. `php artisan refunds:preflight-succeeded-duplicates --json`
6. `php artisan migrate --force` (staging uniquement).
7. Vérifier colonne `succeeded_order_id_guard` et index `refunds_uq_one_succeeded_per_order`.