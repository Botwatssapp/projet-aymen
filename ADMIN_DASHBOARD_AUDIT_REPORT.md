# AUROUS — Audit readiness Admin Dashboard

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-11-27  
**Mode audit :** **lecture seule** — aucun fichier source, `.env`, base ou seeders modifiés ; aucune commande destructive.

---

## 1. Verdict global

## **NOT READY**

Le back-office dispose d’une **coque UI** (5 pages) et d’un **garde-fou API minimal** (`GET /admin/ping`, upload média admin).  
**Aucune** fonctionnalité métier admin (catalogue, commandes, clients, analytics, etc.) n’est branchée sur l’API en mode réel. Les données affichées proviennent de **`@/data/admin`** et **`@/data/products`** (mocks front).

Le storefront client et l’API commandes sont opérationnels ; l’**admin dashboard en production métier** ne l’est pas.

---

## 2. Authentification et autorisation

### 2.1 Connexion / session (Sanctum)

| Élément | Comportement |
|---------|----------------|
| Login / register | `POST /api/v1/auth/login|register` → Bearer token + `UserResource` (rôles dans `roles[]`) |
| Frontend | Token dans `localStorage` (`aurous-token`) + Zustand persist `aurous-auth` |
| Logout | `POST /auth/logout` + effacement token ; merge panier côté client |
| `/auth/me` | Rôles chargés si relation `roles` présente (`AuthController::me`) |

**Mappage front (`userMapper.ts`)** : `roles.includes('admin')` → `user.role = 'admin'` ; sinon **`customer`**.  
Le rôle **`manager` (Gestionnaire)** n’est **pas** distingué : affiché comme client (`tier: 'Client'`).

### 2.2 Rôles backend

| Rôle | Slug | Détection |
|------|------|-----------|
| Administrateur | `admin` | `User::isAdmin()` → `hasRole('admin')` |
| Gestionnaire | `manager` | Permissions dans `PermissionsSeeder` ; **pas** traité comme admin |
| Client | `customer` | Inscription par défaut |

### 2.3 Protection API admin

| Route | Middleware | Rôle requis |
|-------|------------|-------------|
| `GET /api/v1/admin/ping` | `auth:sanctum`, **`admin`** (`EnsureUserIsAdmin`) | **Administrateur uniquement** |
| `POST /api/v1/media` | `auth:sanctum`, **`admin`** | **Administrateur uniquement** |

**`EnsureUserHasPermission`** : enregistré (`permission:…`) mais **aucune route** ne l’utilise. Les permissions **manager** (catalogue, commandes, etc.) sont **inertes** côté HTTP.

### 2.4 Tests backend admin (existants)

`SecurityAdminAccessTest` : invité 401, client 403 sur ping, admin 200, client 403 upload média, escalade rôle à l’inscription refusée.

### 2.5 Frontend — `AdminGuard` + routes

| Route | Composant |
|-------|-----------|
| `/admin` | `AdminDashboard` |
| `/admin/commandes` | `AdminOrders` |
| `/admin/catalogue` | `AdminProducts` |
| `/admin/clients` | `AdminCustomers` |
| `/admin/analyses` | `AdminAnalytics` |

**Flux `VITE_USE_MOCKS=false` :**

1. Sans token → redirection `/connexion` (OK).
2. Avec token → `GET /admin/ping` via React Query.
3. Pendant chargement → **spinner plein écran** (pas de contenu admin flashé).
4. Si `admin: true` → `Outlet` rendu.
5. Si erreur ping (ex. client) → **`logout()`** puis redirection `/` (déconnexion agressive).

**Flux mocks** : accès si `user.role === 'admin'` (email `admin*` au login mock).

### 2.6 Écarts Gestionnaire vs Administrateur

| Attendu métier (seed) | Réalité |
|----------------------|---------|
| Gestionnaire accède au back-office avec permissions limitées | **Bloqué** : middleware `admin` = rôle admin strict ; ping échoue → pas d’accès UI API |
| Navigation différenciée par permission | **Absente** : pas de contrôle `manager` ni `permissions` dans l’UI |

### 2.7 Client vs admin

| Vecteur | Résultat |
|---------|----------|
| Client → `/admin` UI | Ping 403 → redirect home (+ logout si query échoue) |
| Client → `/admin/ping` API | **403** (testé) |
| Client → `POST /media` | **403** (testé) |
| Admin provisionné (PHPUnit `admin@aurous.test`) | Ping **200** ; accès UI possible **si** compte admin existe en env local |

**IDOR admin commandes :** API client `GET /orders` reste filtrée par `user_id` même pour admin (documenté dans audit commandes) — pas d’API admin commandes globale.

---

## 3. Statut par fonctionnalité

Légende : **API** = connecté mode réel | **MOCK** = données locales front | **MISSING** = absent | **PARTIAL** = mixte ou incomplet

| Domaine | UI admin | API admin dédiée | Statut |
|---------|----------|------------------|--------|
| **Dashboard / KPIs** | `AdminDashboard.tsx` | Aucune | **MOCK** (`@/data/admin`) |
| **Analytics** | `AdminAnalytics.tsx` | `POST /analytics/events` public (tracking) uniquement | **MOCK** ; pas de rapport admin |
| **Produits** | `AdminProducts.tsx` | Catalogue **GET public** seulement | **MOCK** (liste mock) ; **pas de CRUD** |
| **Catégories** | (liens dashboard) | **GET public** | **MISSING** en admin |
| **Commandes** | `AdminOrders.tsx` | **GET/POST** `/orders` = **client** uniquement | **MOCK** ; pas de vue ops |
| **Clients** | `AdminCustomers.tsx` | Aucune liste utilisateurs admin | **MOCK** (tableau statique) |
| **Inventaire / entrepôts** | Alertes dashboard (mock) | `GET /inventory/{slug}` public | **MISSING** admin |
| **Livraison** | Non exposé admin | Shipping **GET** storefront | **MISSING** admin |
| **Promos / coupons** | Non exposé admin | `GET /promotions`, `POST /coupons/validate` | **MISSING** admin |
| **CMS** | Non exposé admin | `GET` pages/posts/menus publics | **MISSING** admin |
| **Utilisateurs / rôles** | Non exposé admin | Pas d’API assignation rôles | **MISSING** ; `aurous:provision-admin` CLI uniquement |
| **Médias** | Non de page dédiée | `POST /media` **admin** | **PARTIAL** (API existe, **pas d’UI** admin) |

### 3.1 Détail mocks front

- `frontend/src/data/admin.ts` — KPIs, commandes, séries ventes, stock (fictif).
- `frontend/src/pages/admin/AdminProducts.tsx` — filtre sur `products` depuis `@/data/products` (**pas** `fetchProducts` API).
- `AdminCustomers` — constante `CUSTOMERS` inventée.
- `AdminLayout` — profil sidebar « Julianna D. » statique.

### 3.2 API réelle utilisée par l’admin

Uniquement **`verifyAdminAccess()`** → `GET /admin/ping` (`frontend/src/api/admin.ts`).

---

## 4. APIs manquantes et dépendances mock

| Besoin admin | Existant | Manque |
|--------------|----------|--------|
| Liste commandes toutes clients | — | `GET /admin/orders` + policies |
| MAJ statut commande | — | `PATCH` + `orders.manage` |
| CRUD produit / variante | — | Routes protégées `catalog.manage` |
| CRUD catégorie | — | Idem |
| Liste clients | — | `users.view` + pagination |
| Stocks / ajustements | — | `inventory.manage` |
| Config shipping zones | — | `shipping.manage` |
| CRUD coupons | — | `promotions.manage` |
| CMS éditorial | — | `cms.manage` |
| Tableaux de bord | — | Agrégats (revenus, séries) |

Tant que les pages n’appellent pas l’API, **`VITE_USE_MOCKS=false`** ne change **pas** le contenu admin (sauf garde ping).

---

## 5. Risques sécurité (par sévérité)

| Sév. | Risque | Détail |
|------|--------|--------|
| **Moyen** | **Illusion opérationnelle** | UI admin crédible avec données fictives — risque de décisions sur faux chiffres. |
| **Moyen** | **Logout forcé sur échec ping** | Client ou manager visitant `/admin` peut être **déconnecté** entièrement (`AdminGuard` + `logout()`). |
| **Faible** | **Gestionnaire exclu** | Permissions seedées mais **jamais appliquées** ; modèle RBAC partiellement mort. |
| **Faible** | **Manager mappé client** | Pas d’UI pour distinguer ; confusion si permissions ajoutées plus tard. |
| **Faible** | **OrderPolicy admin** non utilisée sur routes client | Admin ne voit pas les commandes tiers via API (isolation OK) mais **pas** de back-office réel. |
| **Info** | Lien `/admin` découvrable | Pas de rate-limit spécifique au-delà de Sanctum/throttle globaux sur ping. |

**Points positifs :** `EnsureUserIsAdmin` sur préfixe `/admin` ; média réservé admin ; escalade rôle à l’inscription bloquée ; tests `SecurityAdminAccessTest`.

---

## 6. Tests et qualité (exécution audit)

| Suite | Résultat |
|-------|----------|
| `php artisan test` | **73 passed** (337 assertions) |
| Dont `SecurityAdminAccessTest` | **6 passed** |
| `npm test` (frontend) | **7 passed** (aucun test admin) |
| `npm run build` | **OK** |
| `npm run lint` | **OK** (avertissements préexistants, hors admin) |

**Manques tests :**

- Frontend : pas de test `AdminGuard`, `verifyAdminAccess`, navigation admin.
- Backend : pas de test **manager** sur ping (403 attendu) ; pas de tests E2E admin métier (N/A sans API).

---

## 7. Phases d’implémentation recommandées (priorité)

### Phase A — Fondation back-office (bloquant « READY »)

1. Contrat API sous `/api/v1/admin/*` (orders list, products CRUD minimal, customers list).
2. Middleware **`admin` OU `permission:`** par route selon `PermissionsSeeder`.
3. Décision produit : **manager** autorisé sur ping / layout avec permissions granulaires.
4. Front : remplacer imports `@/data/admin` par hooks API ; **ne pas** masquer les erreurs API.
5. `AdminGuard` : distinguer 403 (redirect) vs 401 ; éviter `logout()` sur simple accès refusé.

### Phase B — Opérations critiques

6. Admin commandes (liste, détail, statut) — `orders.view` / `orders.manage`.
7. Admin catalogue (produits publiés, stock lecture) — `catalog.view`.
8. Admin clients (lecture seule) — `users.view`.

### Phase C — Enrichissement

9. Inventaire / entrepôts — `inventory.manage`.
10. Shipping, promos, CMS — permissions existantes.
11. Upload média — page UI reliée à `POST /media`.
12. Analytics dashboard — agrégats backend + `analytics.view`.

### Phase D — Qualité

13. Tests Feature PHP par route admin + tests Vitest `AdminGuard`.
14. Documentation provisioning admin (`aurous:provision-admin`) hors seed auto en prod.

---

## 8. Synthèse exécutive

| Question | Réponse |
|----------|---------|
| Admin peut se connecter et passer le ping ? | **Oui**, si compte `admin` existe |
| Client bloqué API/UI ? | **Oui** (API 403 ; UI redirect / logout) |
| Gestionnaire supporté ? | **Non** |
| Dashboard affiche données réelles ? | **Non** (mocks) |
| Gestion commandes/catalogue/clients en API ? | **Non** |
| Prêt pour exploitation admin ? | **NOT READY** |

---

*Audit lecture seule — 2026-11-27 — AUROUS*