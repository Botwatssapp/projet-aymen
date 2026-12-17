# AUROUS — Phase 2 : Intégration tableau de bord admin réel

**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Date :** 2026-11-27

---

## Résumé

Le tableau de bord admin (`/admin`) consomme désormais `GET /api/v1/admin/dashboard` en mode API réelle. Les KPI, le graphique 7 jours et les commandes récentes proviennent de la base Laravel. Les sections sans API (top produits, stocks) affichent un message « phase suivante » sans mocks.

---

## Fichiers modifiés / ajoutés

### Backend

| Fichier | Changement |
|---------|------------|
| `app/Domains/Admin/Services/AdminDashboardService.php` | `build()` : KPI étendus, `sales_trend`, `recent_orders` |
| `app/Domains/Admin/Http/Controllers/AdminDashboardController.php` | Appelle `build()` |
| `tests/Feature/AdminDashboardApiTest.php` | **Nouveau** (5 tests) |
| `tests/Feature/AdminFoundationAuthorizationTest.php` | Structure JSON étendue |

### Frontend

| Fichier | Changement |
|---------|------------|
| `src/api/adminDashboardTypes.ts` | **Nouveau** |
| `src/api/adminDashboardApi.ts` | **Nouveau** |
| `src/api/adminDashboardMapper.ts` | **Nouveau** |
| `src/api/adminDashboardMapper.test.ts` | **Nouveau** |
| `src/api/admin.ts` | Réexport `fetchAdminDashboard` |
| `src/pages/admin/AdminDashboard.tsx` | API React Query, états UI |
| `src/pages/admin/AdminDashboard.integration.test.ts` | **Nouveau** (pas de `@/data/admin`) |
| `src/i18n/locales/fr.json`, `en.json`, `ar.json` | Clés dashboard |

**Non modifié :** autres pages admin (`AdminOrders`, `AdminProducts`, etc.) — utilisent toujours `@/data/admin`.

---

## Contrat API `GET /api/v1/admin/dashboard`

**Auth :** `auth:sanctum` + `admin.panel` + `permission:analytics.view`

```json
{
  "success": true,
  "data": {
    "total_orders": 0,
    "pending_orders": 0,
    "total_customers": 0,
    "published_products": 0,
    "total_sales": 0,
    "currency": "MAD",
    "paid_orders_count": 0,
    "average_order_value": 0,
    "sales_trend": [
      { "date": "2026-11-21", "label": "LUN", "total": 0, "currency": "MAD" }
    ],
    "recent_orders": [
      {
        "order_number": "ORD-…",
        "status": "PAID",
        "grand_total": 250,
        "currency": "MAD",
        "placed_at": "2026-11-27T12:00:00+00:00",
        "items_count": 2,
        "line_preview": "Nom premier article"
      }
    ]
  }
}
```

Aucun e-mail, nom client, `user_id` ou téléphone dans `recent_orders` ni dans les agrégats.

---

## Règles de calcul KPI

| Métrique | Règle |
|----------|--------|
| `total_orders` | `COUNT(*)` commandes (soft-delete exclu par Eloquent) |
| `pending_orders` | Statuts `PENDING`, `PAYMENT_PENDING` uniquement |
| `total_customers` | Utilisateurs avec rôle `customer` |
| `published_products` | Scope `Product::published()` |
| `total_sales` | Somme `grand_total` pour `PAID`, `PROCESSING`, `SHIPPED`, `DELIVERED` |
| `paid_orders_count` | Même filtre que ventes |
| `average_order_value` | `total_sales / paid_orders_count` (0 si aucune vente) |
| `sales_trend` | 7 jours calendaires ; somme quotidienne des ventes réalisées sur `placed_at` |
| `recent_orders` | 8 dernières par `placed_at` ; aperçu ligne sans PII |

**Exclus du CA :** `PENDING`, `PAYMENT_PENDING`, `PAYMENT_FAILED`, `CANCELLED`, `REFUNDED`.

Base vide : totaux numériques à `0`, `recent_orders` = `[]`, `sales_trend` = 7 points à `0`.

---

## Intégration frontend

- `useQuery(['admin', 'dashboard'], fetchAdminDashboard)` si `VITE_USE_MOCKS=false`.
- **Chargement :** spinner plein panneau.
- **Erreur :** `ErrorState` + réessai (`refetch`) ; message dédié si 403 (`analytics.view`).
- **Vide :** bannière `EmptyState` si aucune commande ni vente ni tendance.
- **KPI :** 4 cartes (CA, commandes + hint « en attente », clients, panier moyen) — **sans** pourcentages fictifs.
- **Graphique :** barres réelles `sales_trend` ; sinon texte « aucune vente ».
- **Commandes récentes :** tableau sans colonne client.
- **Top rituels / stocks :** placeholder texte (pas de mocks).

Mode mocks (`VITE_USE_MOCKS≠false`) : message invitant à activer l’API (aucun import `@/data/admin` sur cette page).

---

## Dépendances mocks retirées (dashboard uniquement)

Supprimé de `AdminDashboard.tsx` :

- `adminKpis`, `adminOrders`, `salesSeries`, `stockRows`, `topRituals` depuis `@/data/admin`
- Deltas KPI inventés, graphique comparatif `previous/current` fictif

`frontend/src/data/admin.ts` reste utilisé par **AdminOrders**, **AdminAnalytics**, etc.

---

## Résultats des tests

| Suite | Résultat |
|-------|----------|
| PHP `php artisan test` | **87 passed** (après phase 2) |
| `AdminDashboardApiTest` | 5 passed |
| Frontend `npm test` | **20 passed** |
| Build | OK |
| Lint | Warnings préexistants |

---

## Limitations restantes

1. Pas d’export CSV ni filtre 30 jours (boutons désactivés).
2. Pas de classement produits ni suivi stock (pas d’API).
3. Tendance basée sur `placed_at` : commandes sans `placed_at` n’apparaissent pas dans le graphique.
4. `total_customers` = comptes rôle `customer` (admins non comptés).
5. Autres écrans admin toujours en mock.

---

## Configuration

- Compte admin + permission implicite (admin) ou gestionnaire avec `analytics.view`.
- `VITE_USE_MOCKS=false` + token Sanctum valide pour afficher les KPI en local.