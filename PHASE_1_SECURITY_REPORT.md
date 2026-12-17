# PHASE 1 — Security Hardening & Admin Protection

**Date :** 27 novembre 2026  
**Référence :** `PROJECT_AUDIT_REPORT.md`

---

## 1. Résumé des améliorations

| Domaine | Résultat |
|---------|----------|
| **Modèle admin simplifié** | Un seul rôle opérationnel pour le back-office : `admin` (policies + middleware). |
| **API admin protégée** | Préfixe `/api/v1/admin/*` + middleware `admin` ; point de contrôle `GET /admin/ping`. |
| **Médias admin-only** | `POST/DELETE /media` réservés aux admins. |
| **Frontend `/admin`** | `AdminGuard` : redirection login / boutique ; vérification `GET /admin/ping` hors mocks. |
| **Seeders** | Suppression du mot de passe `password` codé en dur ; provisioning via variables d’env + commande Artisan. |
| **Anti-escalade** | Inscription / profil : champs `role`, `roles`, `is_admin` interdits ; inscription client avec `roles()->sync([customer])`. |
| **Checkout PCI** | Champs PAN/expiry/CVC retirés ; emplacement Stripe Elements documenté. |
| **Analytics** | Liste blanche d’événements, validation, champs sensibles interdits, rate limit `60/min`, sanitisation des propriétés. |
| **`.gitignore` racine** | Règles complètes secrets / deps / builds / SQLite. |

---

## 2. Architecture d’autorisation admin

```
Client React
    → Bearer Sanctum
    → GET /api/v1/admin/ping  (middleware: auth:sanctum + admin)

Middleware EnsureUserIsAdmin
    → 401 si non authentifié
    → 403 si authentifié mais pas role slug « admin »

Toutes les futures routes sous :
    app/Domains/Admin/Routes/api.php  (préfixe admin, middleware admin)

Opérations médias :
    auth:sanctum + admin
```

Le rôle **manager** peut subsister en base (données historiques) mais **n’a plus de droits admin** dans les policies (uniquement `isAdmin()`).

---

## 3. Fichiers créés

| Fichier |
|---------|
| `backend/app/Domains/Auth/Http/Middleware/EnsureUserIsAdmin.php` |
| `backend/app/Domains/Admin/Routes/api.php` |
| `backend/app/Domains/Admin/Http/Controllers/AdminAccessController.php` |
| `backend/app/Console/Commands/ProvisionAdminCommand.php` |
| `backend/tests/Feature/SecurityAdminAccessTest.php` |
| `backend/tests/Feature/SecurityAnalyticsTest.php` |
| `backend/tests/Feature/SecurityOrderCheckoutTest.php` |
| `frontend/src/components/auth/AdminGuard.tsx` |
| `frontend/src/api/admin.ts` |
| `frontend/src/api/envelope.ts` |
| `frontend/src/api/userMapper.ts` |
| `.gitignore` (racine) |
| `PHASE_1_SECURITY_REPORT.md` |

---

## 4. Fichiers modifiés (principaux)

| Fichier | Changement |
|---------|------------|
| `backend/bootstrap/app.php` | Alias middleware `admin` |
| `backend/database/seeders/AdminUserSeeder.php` | Provisioning sécurisé |
| `backend/app/Domains/Auth/Services/AuthService.php` | `sync` rôle client à l’inscription |
| `backend/app/Domains/*/Policies/*` | Admin uniquement |
| `backend/app/Domains/Media/Routes/api.php` | Middleware `admin` |
| `backend/app/Domains/Analytics/*` | Validation, throttle, sanitisation |
| `backend/app/Providers/DomainServiceProvider.php` | Rate limiter `analytics` |
| `backend/config/aurous.php` | Liste blanche analytics |
| `backend/.env.example`, `backend/phpunit.xml` | Variables admin / client test |
| `backend/database/factories/UserFactory.php` | Mot de passe factory renforcé |
| `frontend/src/routes/index.tsx` | `AdminGuard` |
| `frontend/src/api/auth.ts` | Enveloppe API + mapping rôles |
| `frontend/src/pages/Checkout.tsx` | Sans saisie carte |
| `frontend/src/i18n/locales/*.json` | Textes Stripe Elements (préparation) |

---

## 5. Provisionnement administrateur

### Développement / tests (seed)

Dans `backend/.env` :

```env
AUROUS_ADMIN_EMAIL=admin@aurous.local
AUROUS_ADMIN_PASSWORD=<mot-de-passe-fort-unique>
```

Puis :

```bash
cd backend
php artisan migrate:fresh --seed
```

En **production**, le seeder **ne crée pas** d’admin si un admin existe déjà et **n’accepte pas** les variables en dehors de `local` / `testing` sans garde-fous.

### Production (recommandé)

```bash
cd backend
php artisan aurous:provision-admin --email=admin@votre-domaine.com
```

- Mot de passe ≥ 12 caractères (lettres, chiffres, symboles).
- Refus de promouvoir un compte **client** existant avec le même email.
- Aucun mot de passe affiché dans les logs.

### Tests PHPUnit

Variables injectées via `phpunit.xml` :

- Admin : `admin@aurous.test` / `SecretAdmin123!`
- Client : `client@aurous.test` / `SecretClient123!`

### Frontend admin (mode API réelle)

1. `frontend/.env` : `VITE_USE_MOCKS=false`, `VITE_API_URL=http://localhost:8000/api/v1`
2. Connexion avec le compte admin provisionné.
3. Accès `/admin` → vérification serveur `GET /admin/ping`.

### Frontend (mode mocks, défaut)

- Connexion avec un email commençant par `admin` conserve le comportement démo mock (rôle `admin` côté client uniquement).

---

## 6. Tests exécutés (résultats réels)

| Commande | Résultat |
|----------|----------|
| `php artisan test` | **PASS — 21 tests, 68 assertions** (~4,7 s) |
| `npm run build` | **PASS** |
| `npm run lint` | **PASS** (8 avertissements oxlint, inchangés) |

Nouveaux tests couvrant : accès admin API, médias, escalation register, analytics, commandes sans champs carte.

**Non exécuté :** tests E2E navigateur sur `AdminGuard` (pas de Vitest/Playwright configuré).

---

## 7. Vulnérabilités / risques restants

| Risque | Priorité | Note |
|--------|----------|------|
| `VITE_USE_MOCKS=true` par défaut | Haute | L’admin UI reste en données mock sans API réelle. |
| Tokens Sanctum en `localStorage` | Moyenne | XSS pourrait voler le token (phase ultérieure : cookies httpOnly). |
| Rôle `manager` encore en BDD | Faible | Sans droits ; peut être retiré dans une migration dédiée. |
| Pas de CRUD admin API | Attendu | Phase 2+ ; routes futures doivent réutiliser le préfixe `admin`. |
| Dashboard admin toujours statique | Faible | Hors périmètre Phase 1. |
| Intégration checkout ↔ commandes API | Moyenne | Hors Phase 1 ; pas de PAN côté front. |
| CI GitHub | Non vérifié localement | Workflows présents ; exécution cloud non auditée ici. |

---

## 8. Configuration manuelle requise

1. Définir `AUROUS_ADMIN_EMAIL` / `AUROUS_ADMIN_PASSWORD` en local OU utiliser `aurous:provision-admin`.
2. Adapter `CORS_ALLOWED_ORIGINS` et `SANCTUM_STATEFUL_DOMAINS` en production (déjà documentés dans `backend/.env.example`).
3. Passer `VITE_USE_MOCKS=false` pour valider le garde admin contre l’API réelle.
4. Ne **jamais** committer `backend/.env`.

---

## 9. Definition of Done — Phase 1

| Critère | Statut |
|---------|--------|
| Seul le compte **admin** accède aux opérations admin protégées (API) | ✅ |
| Clients ne peuvent pas escalader via register/profil | ✅ |
| Autorisation backend indépendante du front | ✅ |
| Mots de passe admin prévisibles supprimés des seeders | ✅ |
| Checkout sans transmission de données carte | ✅ |
| Analytics durci (validation + throttle) | ✅ |
| `.gitignore` racine configuré | ✅ |
| Tests backend + build/lint front OK | ✅ |

---

*Phase 2 (intégration API boutique, CRUD admin, paiements réels) non entamée, conformément aux consignes.*