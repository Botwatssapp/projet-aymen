# AUROUS — Connexion Laravel → Docker MySQL 8.4

## 1. Configuration effective (sans secrets)

| Paramètre | Valeur |
|-----------|--------|
| Driver (`DB_CONNECTION`) | `mysql` |
| Hôte | `127.0.0.1` (port publié du conteneur, Laravel sur Windows) |
| Port | `3306` |
| Base | `aurous` |
| Utilisateur | `aurous` |
| Mot de passe | *(défini dans `.env` local — identique au compose, non reproduit ici)* |

Fichiers mis à jour :

- `backend/.env` — identifiants Docker `aurous` / mot de passe compose.
- `backend/.env.example` — placeholders (`DB_PASSWORD` vide + commentaire docker-compose).

Commande : `php artisan config:clear` — **exécutée**.

## 2. Preuve de connexion (pas MariaDB / pas SQLite)

Vérification via bootstrap Laravel + SQL :

| Contrôle | Résultat |
|----------|----------|
| `config('database.default')` | `mysql` |
| `SELECT VERSION()` | **8.4.13** (MySQL Docker) |
| `SELECT DATABASE()` | **aurous** |
| Tables avant migration | **0** (base Docker vide, comme attendu) |
| Tables après migration | **66** |

**Exclusion MariaDB/XAMPP :** l’ancienne config utilisait `root` sans mot de passe (MariaDB 10.4.x). La connexion actuelle exige l’utilisateur `aurous` : seul le MySQL Docker accepte cette paire — **pas de repli silencieux vers SQLite** (`default` = `mysql`).

**SQLite préservé :** `backend/database/database.sqlite` — **fichier toujours présent**, non utilisé par l’application.

**Seeders :** non exécutés (conformément à la consigne).

## 3. Migrations

| Action | Détail |
|--------|--------|
| Commande | `php artisan migrate --force` |
| Interdites | `migrate:fresh`, `db:wipe` — **non utilisées** |
| `php artisan migrate:status` | Toutes les migrations au statut **Ran** (aucune *Pending*) |

Aucune erreur de compatibilité MySQL 8.4 signalée pendant la migration.

## 4. Schéma

- **Nombre de tables** dans `aurous` : **66** (incluant `migrations`, `sessions`, domaines catalogue/commandes/panier, etc.).
- Stack Docker complète : **non démarrée** (uniquement le conteneur MySQL déjà actif côté utilisateur).

## 5. Tests backend

| Suite | Base utilisée | Résultat |
|-------|---------------|----------|
| `php artisan test` | SQLite `:memory:` (`phpunit.xml` — isolé) | **64 passed** (297 assertions) |

Les tests **ne modifient pas** la base Docker de développement.

## 6. Problèmes restants / suites manuelles

1. **`php artisan db:seed`** — non lancé ; catalogue et comptes démo absents tant que vous n’approuvez pas le seed.
2. **`php artisan serve`** — redémarrer si un serveur tournait encore avec l’ancienne config en cache.
3. **Conflit de port 3306** — si XAMPP MariaDB et Docker MySQL sont actifs simultanément, vérifier que le port publié pointe bien vers le conteneur MySQL 8.4 (mapping Docker).
4. **CI** — inchangée : copie `.env.example` + PHPUnit sur SQLite en mémoire.

## 7. Conclusion

Laravel (exécution native Windows) est **connecté de façon vérifiable** à **MySQL 8.4.13** sur la base vide **`aurous`**, schéma créé par `migrate` uniquement.

---
*Rapport — 2026-11-27 — AUROUS*