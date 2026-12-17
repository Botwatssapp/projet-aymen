# AUROUS — Phase 1 : Fondation API Admin & autorisation par rôles

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-11-27

---

## Résumé

Fondation back-office sécurisée : middleware staff, endpoints `me` / `ping` / `dashboard`, permissions par route, garde React corrigée (plus de logout client sur `/admin`). Les pages admin restent sur mocks locaux (hors périmètre phase 1).

---

## Fichiers modifiés / ajoutés

### Backend

| Fichier | Action |
|---------|--------|
| `app/Domains/Auth/Http/Middleware/EnsureUserCanAccessBackoffice.php` | **Ajout** |
| `app/Domains/Users/Models/User.php` | `isManager()`, `canAccessBackoffice()` |
| `app/Domains/Admin/Services/AdminDashboardService.php` | **Ajout** |
| `app/Domains/Admin/Http/Controllers/AdminDashboardController.php` | **Ajout** |
| `app/Domains/Admin/Http/Resources/AdminStaffCapabilitiesResource.php` | **Ajout** |
| `app/Domains/Admin/Http/Controllers/AdminAccessController.php` | `me()`, ping enrichi |
| `app/Domains/Admin/Routes/api.php` | `me`, `dashboard` |
| `app/Domains/Media/Routes/api.php` | `admin.panel` + `permission:media.manage` |
| `bootstrap/app.php` | alias `admin.panel` |
| `tests/Feature/AdminFoundationAuthorizationTest.php` | **Ajout** |
| `tests/Feature/SecurityAdminAccessTest.php` | ping/me |

### Frontend

| Fichier | Action |
|---------|--------|
| `src/api/admin.ts` | `fetchAdminMe`, types capabilities |
| `src/components/auth/AdminGuard.tsx` | `/admin/me`, pas de logout sur 403 |
| `src/components/auth/adminGuardLogic.ts` | **Ajout** (décision garde) |
| `src/components/auth/adminGuardLogic.test.ts` | **Ajout** |
| `src/api/userMapper.ts` | rôle `manager` |
| `src/types/index.ts` | `role` inclut `manager` |
| `vitest.config.ts` | inclut `*.test.tsx` |

---

## Architecture d’autorisation

### Principes

1. **Refus par défaut** sur le préfixe `/api/v1/admin/*` et sur les actions staff sensibles.
2. **Administrateur** : accès back-office complet ; `User::hasPermission()` retourne toujours vrai pour un admin.
3. **Gestionnaire** : accès back-office **uniquement** si le rôle `manager` porte **au moins une permission** en base (pivot `permission_role`).
4. **Client** : **403** sur toutes les routes admin ; comportement commandes / panier inchangé.

### Middlewares (alias `bootstrap/app.php`)

| Alias | Classe | Rôle |
|-------|--------|------|
| `admin.panel` | `EnsureUserCanAccessBackoffice` | Admin **ou** manager avec ≥1 permission |
| `admin` | `EnsureUserIsAdmin` | Admin strict (conservé pour usage futur) |
| `permission:*` | `EnsureUserHasPermission` | Au moins une permission listée (OR) |
| `role:*` | `EnsureUserHasRole` | Inchangé |

### Modèle `User`

- `canAccessBackoffice()` : `isAdmin()` OU (`isManager()` ET permissions non vides).
- Aucun accès implicite pour gestionnaire sans permissions sur le rôle.

### Médias

- `POST/DELETE /api/v1/media` : `auth:sanctum` → `admin.panel` → `permission:media.manage`.

---

## Matrice des permissions (extrait phase 1)

| Endpoint | Middleware | Admin | Manager (défaut seed) | Manager (sans perm.) | Client |
|----------|------------|-------|------------------------|----------------------|--------|
| `GET /admin/ping` | `admin.panel` | ✅ | ✅ (si permissions) | ❌ | ❌ |
| `GET /admin/me` | `admin.panel` | ✅ | ✅ | ❌ | ❌ |
| `GET /admin/dashboard` | `admin.panel` + `analytics.view` | ✅ | ✅ | ❌ (pas `analytics.view`) | ❌ |
| `POST /media` | `admin.panel` + `media.manage` | ✅ | ✅ (si `media.manage`) | ❌ | ❌ |

Permissions définies dans `PermissionsSeeder` (non modifié dans cette phase). Le rôle `manager` en seed conserve la liste `MANAGER_PERMISSIONS` existante ; **aucune** permission élargie artificiellement.

---

## Endpoints implémentés

### `GET /api/v1/admin/ping`

- Auth Sanctum + `admin.panel`.
- Réponse : `ok`, `user_id`, `backoffice`, `admin` (bool admin strict), `capabilities` (resource).

### `GET /api/v1/admin/me`

- Auth Sanctum + `admin.panel`.
- Réponse : `user` (`UserResource`, sans mot de passe), `capabilities` (`is_administrator`, `is_manager`, `permissions[]`).

### `GET /api/v1/admin/dashboard`

- Auth Sanctum + `admin.panel` + `permission:analytics.view`.
- Agrégats DB réels :
  - `total_orders`
  - `pending_orders` (`PENDING`, `PAYMENT_PENDING`)
  - `total_customers` (utilisateurs avec rôle `customer`)
  - `published_products` (scope `published`)
  - `total_sales` (somme `grand_total` pour statuts payés : PAID, PROCESSING, SHIPPED, DELIVERED)
  - `currency`
- Aucune donnée personnelle dans la réponse.

---

## Frontend

- **`AdminGuard`** : React Query sur `GET /admin/me`.
- **403** → redirection `/` **sans** `logout()` (session boutique conservée).
- **401** → redirection connexion (intercepteur axios continue de retirer le token sur 401 hors panier).
- Mode mocks : accès si `role === 'admin'` ou `role === 'manager'`.
- **Pages admin** (`AdminDashboard`, commandes, catalogue, etc.) : **toujours mocks** (`@/data/admin`, `@/data/products`) — non branchées à `GET /admin/dashboard`.

---

## Résultats des tests

| Suite | Résultat |
|-------|----------|
| PHP `php artisan test` | **82 passed** (388 assertions) |
| Frontend `npm test` | **14 passed** (dont 7 `adminGuardLogic`) |
| `npm run build` | OK |
| `npm run lint` | Warnings préexistants uniquement |

Nouveaux tests backend : `AdminFoundationAuthorizationTest` (8 scénarios).  
Customer : `OrderCustomerAuthorizationTest`, `SecurityAdminAccessTest` inchangés ou étendus sans régression.

---

## Limitations restantes

1. Pas de CRUD admin (produits, commandes ops, utilisateurs, etc.).
2. UI dashboard n’appelle pas encore `GET /admin/dashboard`.
3. Navigation admin non filtrée par permission côté React.
4. `EnsureUserIsAdmin` (`admin`) non utilisé sur les routes admin ; routes futures devront composer `admin.panel` + `permission:…` au besoin.
5. Un compte **administrateur** sans rôle `manager` n’est pas compté dans `total_customers` (comptage par rôle `customer` uniquement — cohérent avec les comptes provisionnés).

---

## Migration / configuration manuelle

- **Aucune nouvelle migration** requise (tables `roles`, `permissions`, `permission_role` déjà présentes).
- Exécuter `RolesSeeder` + `PermissionsSeeder` si base vide (déjà dans `DatabaseSeeder`).
- Admin local : `AUROUS_ADMIN_EMAIL` / `AUROUS_ADMIN_PASSWORD` ou `php artisan aurous:provision-admin`.
- Gestionnaire de test : affecter le rôle `manager` en base (permissions via pivot rôle — pas de seed automatique de compte manager dans cette phase).
- Frontend API réelle : `VITE_USE_MOCKS=false` et `VITE_API_URL` pointant vers Laravel.

---

## Phase suivante suggérée

1. Brancher `AdminDashboard.tsx` sur `GET /admin/dashboard` (lecture seule).
2. Routes admin commandes/catalogue avec `permission:orders.*` / `catalog.*`.
3. Filtrage menu `AdminLayout` selon `capabilities.permissions`.