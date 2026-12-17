# Phase 3.3 — Vérification E2E API réelle & stabilisation

## 1. Environnement

| Élément | Valeur |
|---------|--------|
| OS | Windows 10 (`10.0.22621`) |
| Backend | Laravel (`backend/`), `APP_ENV` local, **`.env` présent`** |
| Base de données | `DB_CONNECTION=sqlite` (fichier local persistant — **aucun `migrate:fresh` exécuté**) |
| Migrations | Toutes appliquées (`php artisan migrate:status` : OK) |
| Serveur API live | `php artisan serve` sur `http://127.0.0.1:8000` (**démarré pour les smoke tests**) |
| Frontend React | **Non démarré** (`npm run dev` non lancé) — build / tests unitaires Vitest uniquement |
| Données | Comptes jetables créés via tests PHPUnit (`:memory:`) et requêtes HTTP smoke (`e2e-live-*@example.com`) |

## 2. Configuration mode API (sans secrets)

### Backend (`.env.example` aligné)

- `APP_URL=http://localhost:8000`
- `FRONTEND_URL=http://localhost:5173`
- `CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173`
- `SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173`
- `DB_CONNECTION=sqlite` (développement)

### Frontend

- Fichier **`frontend/.env` absent** — seul `frontend/.env.example` est versionné.
- Pour l’API réelle : créer `frontend/.env` avec  
  `VITE_API_URL=http://localhost:8000/api/v1` et **`VITE_USE_MOCKS=false`**.
- Rappel code : `USE_MOCKS` n’est actif que si `VITE_USE_MOCKS !== 'false'` (`frontend/src/api/client.ts`) — les échecs API **ne basculent pas** vers les mocks.

### CORS / Sanctum (inspection)

- `config/cors.php` : `paths` = `api/*`, `sanctum/csrf-cookie`, credentials autorisés, origines Vite par défaut.
- Auth API : **Bearer Sanctum** (`personal_access_tokens`), pas de session cookie obligatoire pour le flux testé.

## 3. Types de vérification

| Type | Description |
|------|-------------|
| **Automatisé PHPUnit** | Requêtes HTTP via kernel Laravel + SQLite `:memory:` + `DatabaseSeeder` |
| **Intégration HTTP live** | PowerShell `Invoke-RestMethod` contre `127.0.0.1:8000` (SQLite persistant) |
| **Navigateur / E2E UI** | **Non exécuté** dans cette phase (voir § 11) |
| **Vitest frontend** | Mappers / idempotence checkout uniquement (pas de réseau) |

## 4. Scénarios A → H

Légende : **PASS** | **FAIL** | **BLOCKED** | **NOT TESTED**

| Scénario | Statut global | Automatisé | Live API | Navigateur |
|----------|---------------|------------|----------|------------|
| **A — Authentification** | **PASS** (partiel UI) | PASS : `AuthApiTest`, persistance token `E2ePurchaseFlowApiTest` | PASS : register → `me` → **logout → `me` 401** | NOT TESTED : refresh page, routes protégées UI |
| **B — Fusion panier invité** | **PASS** | PASS : `CartMergeTest` (6 tests, idempotence merge) | NOT TESTED | NOT TESTED |
| **C — Sélection adresse** | **PASS** | PASS : `AddressApiTest`, rejet adresse tiers `OrderApiTest` | PASS : création adresse + commande avec `shipping_address_uuid` | NOT TESTED : défaut auto au checkout |
| **D — Devis livraison** | **PASS** | PASS : `E2ePurchaseFlowApiTest` (totaux panier, `cost`, pays XX vide) | PASS : `GET /shipping/quote?country=MA` → 3 options, `cart_total=189` | NOT TESTED |
| **E — Création commande** | **PASS** | PASS : `OrderApiTest` (18 scénarios, stock, panier converti, snapshots) | PASS : commande `AUR-*`, statut `PENDING` | NOT TESTED : page succès React |
| **F — Idempotence** | **PASS** | PASS : `OrderApiTest::test_idempotent_requests_do_not_duplicate_orders` | NOT TESTED (même clé en double HTTP) | NOT TESTED |
| **G — Historique & détail** | **PASS** | PASS : liste IDOR-safe, pagination `E2ePurchaseFlowApiTest` | PARTIEL : commande créée en live, liste non re-vérifiée en HTTP | NOT TESTED |
| **H — Annulation** | **PASS** | PASS : annulation + libération stock `E2ePurchaseFlowApiTest`, 403 si expédiée | NOT TESTED | NOT TESTED : dialogue confirmation UI |

### Détail scénario A (live)

```
POST /api/v1/auth/register        → 201, token Bearer
GET  /api/v1/auth/me              → 200
POST /api/v1/auth/logout          → 200
GET  /api/v1/auth/me              → 401  ✓
```

## 5. Cas limites & erreurs (automatisé)

Couvert principalement par `OrderApiTest`, `CartApiTest`, `SecurityOrderCheckoutTest` :

| Cas | Résultat attendu | Statut |
|-----|-------------------|--------|
| Panier vide | 422 | PASS |
| Produit dépublié / stock insuffisant | 422 | PASS |
| UUID adresse invalide / autre client | 404 | PASS |
| Totaux client interdits | 422 validation | PASS |
| Coupon invalide / expiré | 422 | PASS |
| Commande échouée → panier actif conservé | PASS | PASS |
| Liste / détail sans auth | 401 | PASS |
| Champs carte interdits | validation | PASS |

**Non vérifiés en live :** panne réseau simulée côté navigateur, expiration token au-delà du logout.

## 6. Exemples requêtes / réponses (redacted)

**Devis livraison (live, extrait)**

```json
{
  "success": true,
  "data": {
    "country": "MA",
    "cart_total": 189,
    "weight_kg": 0.45,
    "options": [
      { "code": "pickup-agadir", "cost": 0, "min_days": 1, "max_days": 2 },
      { "code": "ma-standard", "cost": 35, "min_days": 2, "max_days": 4 }
    ]
  }
}
```

**Création commande (live, extrait)**

```json
{
  "success": true,
  "data": {
    "order_number": "AUR-20261127-******",
    "status": "PENDING",
    "payment_status": "unpaid",
    "totals": { "grand_total": "..." }
  }
}
```

## 7. Vérifications base de données

| Vérification | Mécanisme | Résultat |
|--------------|-----------|----------|
| Stock réservé à la création | `OrderApiTest` | PASS |
| Panier `converted` après succès | `OrderApiTest` | PASS |
| Aucune commande si adresse invalide | `OrderApiTest` | PASS |
| Stock libéré après annulation | `E2ePurchaseFlowApiTest` | PASS |
| Commande live en SQLite persistant | Inspection implicite via réponse API ordre créée | OK (non audit SQL manuel) |

## 8. Anomalies découvertes & correctifs

### 8.1 Déconnexion API : jeton Bearer non révoqué

**Symptôme :** `POST /auth/logout` répondait 200 mais le jeton restait valide lorsque `currentAccessToken()` était null (flux Bearer PHPUnit et clients SPA).

**Correctif :**

- `AuthService::logout()` : repli via `PersonalAccessToken::findToken($bearerToken)` avec contrôle `tokenable_id`.
- `AuthController::logout()` : transmission de `$request->bearerToken()`.

**Vérification :** suppression en base (`tokens()->count() === 0`) + smoke HTTP `me` → **401**.

### 8.2 Nouvelle suite d’intégration

- Fichier : `backend/tests/Feature/E2ePurchaseFlowApiTest.php` (7 tests : auth, shipping, annulation, pagination, logout).
- `AuthApiTest::test_logout_revokes_bearer_token` ajouté.

Aucune nouvelle règle métier (livraison, taxes, paiement, annulation) inventée.

## 9. Tests automatisés & qualité

### Backend — `php artisan test`

```
Tests:    64 passed (297 assertions)
Durée:    ~5–9 s
```

*(56 + 1 auth logout + 7 E2E flow − doublons = 64)*

### Frontend

| Commande | Résultat |
|----------|----------|
| `npm test` | **4 passed** (2 fichiers Vitest) |
| `npm run build` | **OK** |
| `npm run lint` (`oxlint`) | **0 erreur** (avertissements react-hooks / compiler préexistants) |

### Routes

`php artisan route:list --path=api/v1` → **64 lignes** de routes listées.

## 10. Problèmes restants

1. **E2E navigateur** : checkout React, badges, CORS depuis `localhost:5173`, session après F5, merge panier côté UI — **non validés** sans `npm run dev` + parcours manuel ou Playwright.
2. **`frontend/.env`** non créé dans le dépôt : l’opérateur doit poser `VITE_USE_MOCKS=false` localement.
3. **Logout / requête suivante dans la même instance PHPUnit** : après révocation, un second appel `me` dans **le même test** peut encore renvoyer 200 à cause du cache de garde Sanctum en environnement de test ; la révocation en base est validée (`PersonalAccessToken::findToken` → null) et le smoke HTTP confirme le **401** réel.
4. **Idempotence & annulation** : non rejoués en double sur le serveur live (seulement PHPUnit).
5. **Lint frontend** : avertissements `oxlint` sur pages hors périmètre commande (inchangés).

## 11. Étapes manuelles recommandées (opérateur)

1. Créer `frontend/.env` :

   ```
   VITE_API_URL=http://localhost:8000/api/v1
   VITE_USE_MOCKS=false
   ```

2. Terminal 1 : `cd backend && php artisan serve`
3. Terminal 2 : `cd frontend && npm run dev`
4. Navigateur : invité → ajouter produit → connexion → vérifier panier fusionné (quantités, pas de double merge après F5).
5. Checkout : adresse par défaut sélectionnée, devis livraison affiché depuis API (pas de prix mock).
6. Confirmer commande → page succès avec numéro réel → historique compte → détail → annulation si `is_cancellable`.
7. DevTools Réseau : vérifier en-têtes `Authorization`, `Idempotency-Key` sur `POST /orders`, absence de repli mock si API en erreur.

## 12. Synthèse honnête

- Le **parcours achat côté API** (adresse, devis, commande, politiques d’erreur, idempotence, annulation, liste) est **vérifié en profondeur via PHPUnit** et **partiellement confirmé sur serveur Laravel réel** (register → panier → quote → order → logout).
- L’**intégration UI React ↔ API** repose sur l’implémentation Phase 3.2 + build/tests verts ; le **clic utilisateur bout en bout** reste à valider manuellement.
- Un **défaut concret de déconnexion Bearer** a été corrigé et validé en HTTP live.

---
*Rapport généré — Phase 3.3 AUROUS — 2026-11-27*