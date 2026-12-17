# AUROUS — Bascule développement vers MySQL

## 1. Fichiers modifiés

| Fichier | Changement |
|---------|------------|
| `backend/.env` | `DB_CONNECTION=mysql`, hôte/port/base/utilisateur configurés ; SQLite conservé en commentaire (fichier non touché). |
| `backend/.env.example` | MySQL comme configuration par défaut documentée ; option SQLite commentée ; note Docker Compose. |
| `backend/config/database.php` | Valeur par défaut de `DB_CONNECTION` : `mysql` (au lieu de `sqlite`) si variable absente. |

**Non modifiés (volontairement)**

- `backend/database/database.sqlite` — **intact**, non supprimé, non migré.
- `backend/phpunit.xml` — tests toujours sur SQLite `:memory:` (isolation).
- `docker-compose.yml` — déjà `mysql:8.4`, service `aurous` / utilisateur `aurous`.
- Migrations — aucune altération du SQL.

## 2. Configuration MySQL (sans secrets)

### Développement local (hors Docker)

| Variable | Valeur |
|----------|--------|
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `127.0.0.1` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `aurous` |
| `DB_USERNAME` | `root` |
| `DB_PASSWORD` | *(vide dans `.env` local — à adapter selon l’installation)* |

### Docker Compose (si Docker disponible)

| Variable | Valeur |
|----------|--------|
| `DB_HOST` | `mysql` |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `aurous` |
| `DB_USERNAME` | `aurous` |
| `DB_PASSWORD` | *(défini dans `docker-compose.yml`, ne pas versionner)* |

Image : **`mysql:8.4`** (service `mysql` dans `docker-compose.yml`).

## 3. Compatibilité migrations / MySQL

**Inspection**

- Aucune migration n’utilise `PRAGMA`, syntaxe SQLite brute ou contournements `Schema::disableForeignKeyConstraints()` spécifiques SQLite.
- Usage standard Laravel : `uuid`, `json`, `enum`, `decimal`, clés étrangères — compatible MySQL/MariaDB 8.x.
- Code métier : commentaire documentaire dans `InventoryService` (verrous pessimistes effectifs sous MySQL) — **aucun correctif requis**.

**Problèmes corrigés en migration**

- **Aucun** — les migrations se sont exécutées sans erreur sur le serveur connecté.

## 4. Données SQLite existantes

- Le fichier `backend/database/database.sqlite` **existe toujours** (`Test-Path` : OK).
- **Aucune copie automatique** des données SQLite → MySQL (intégrité et mapping non garantis sans plan validé).
- Base MySQL `aurous` créée **vide**, puis `php artisan migrate` (pas de `migrate:fresh` / `db:wipe`).

**Si vous devez récupérer des données SQLite** : prévoir un export/import manuel ou un script dédié (mapping tables, UUID, commandes E2E smoke) — **approbation explicite requise** avant toute opération.

## 5. Vérification de connexion

| Contrôle | Résultat |
|----------|----------|
| Port `3306` sur `127.0.0.1` | **Ouvert** |
| Création base `aurous` | **OK** (`CREATE DATABASE IF NOT EXISTS`) |
| `php artisan migrate` | **OK** (toutes les migrations en statut *Ran*) |
| `php artisan db:show` | **Échec partiel** : erreur `performance_schema.session_status` (installation locale incomplète / type MariaDB) — **n’empêche pas** l’application ni les migrations |
| `SELECT VERSION()` via Laravel | **`10.4.32-MariaDB`** |

### Écart important : MySQL 8.4 vs serveur actuel

- **Docker** : non disponible sur cette machine (`docker` absent du PATH).
- Le service écoutant sur `127.0.0.1:3306` est **MariaDB 10.4.32** (souvent fourni par XAMPP/WAMP), **pas MySQL 8.4**.
- Les migrations et l’API Laravel **fonctionnent** sur ce moteur (compatible MySQL pour les schémas utilisés).
- Pour **MySQL 8.4 strict** : installer Docker Desktop et lancer `docker compose up -d mysql`, puis ajuster `.env` (`DB_HOST=127.0.0.1`, utilisateur `aurous` ou `root` selon le compose).

## 6. Migrations exécutées

- **Oui**, sur une base `aurous` **vide** nouvellement créée.
- Commande : `php artisan migrate --force` (aucune commande destructive).
- **Seed** : non lancé automatiquement — exécuter `php artisan db:seed` si vous avez besoin du catalogue / comptes démo.

## 7. Tests

| Suite | Base | Résultat |
|-------|------|----------|
| `php artisan test` | SQLite `:memory:` (`phpunit.xml`) | **64 passed** (297 assertions) |

La CI GitHub (`.github/workflows/ci.yml`) continue d’utiliser `.env.example` + SQLite via PHPUnit — inchangé.

## 8. Étapes manuelles restantes

1. **MySQL 8.4 (optionnel)** : Docker Desktop → `docker compose up -d mysql` → aligner `.env` sur les identifiants du compose.
2. **Mot de passe root** : si la connexion échoue, renseigner `DB_PASSWORD` dans `.env` (ne pas le committer).
3. **Créer la base** si absente :  
   `CREATE DATABASE aurous CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`
4. **Données de démo** : `php artisan db:seed` sur MySQL (base neuve).
5. **Migration données SQLite** : demander un plan dédié avant export/import.
6. **Serveur dev** : redémarrer `php artisan serve` après changement `.env` pour utiliser MySQL.
7. **`performance_schema`** : si `db:show` échoue, réparer l’installation MariaDB/MySQL locale ou ignorer si l’app fonctionne.

---
*Rapport — 2026-11-27 — AUROUS*