# AUROUS — Post-seeding readiness (audit lecture seule)

**Date :** 2026-11-27  
**Projet :** `C:\Users\hp\OneDrive\Desktop\Projet Aymen`  
**Périmètre :** aucune modification de code, `.env`, base, Docker, ni seeders ; **aucun test navigateur** exécuté.

---

## 1. Verdict

## **READY WITH WARNINGS**

La base Docker MySQL **8.4.13** et les données seed storefront sont **cohérentes** et **vérifiables en lecture seule**. Le parcours API réel est **prêt côté backend** dès que Laravel tourne. Le front **risque encore d’utiliser les mocks** tant que `frontend/.env` est vide. Les **images produit** seedées pointent vers des chemins **absents** du disque. **`php artisan serve` n’était pas joignable** au moment de l’audit (health HTTP en échec).

---

## 2. État vérifié

### 2.1 Connexion Laravel (exécution Windows native)

| Élément | Valeur observée |
|---------|-----------------|
| Mode | **Laravel sur Windows** (`php artisan serve` / CLI), **pas** le conteneur `backend` Compose |
| `APP_ENV` | `local` |
| `APP_URL` | `http://localhost:8000` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `127.0.0.1` (port Docker MySQL publié) |
| `DB_DATABASE` | `aurous` |
| Utilisateur BDD | `aurous` (mot de passe présent dans `.env` local — **non reproduit ici**) |
| `SELECT VERSION()` | **8.4.13** |
| `SELECT DATABASE()` | **aurous` |

**Compose vs Windows :** `docker-compose.yml` configure le service `backend` avec `DB_HOST=mysql`, Redis, sessions Redis. Le **`.env` actuel** cible **127.0.0.1** + `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=database` — adapté à **MySQL Docker seul** + PHP local, **sans** stack Compose complète.

### 2.2 Données seed (relecture SQL, alignée avec votre inventaire)

| Entité | Comptage audit SQL |
|--------|-------------------|
| Produits publiés | **14** |
| Catégories | **12** |
| Variantes | **19** |
| Inventaires | **19** |
| Méthodes MA (`ma-standard`, `ma-express`, `pickup-agadir`) | **3** |

Rôles (3), pays/villes, entrepôts, zones shipping : **non re-comptés** — conformes à votre liste post-seed.

### 2.3 API HTTP live

| Test | Résultat |
|------|----------|
| `GET http://127.0.0.1:8000/api/v1/health` | **Indisponible** (connexion refusée — serveur Laravel non démarré pendant l’audit) |

Les endpoints catalogue n’ont **pas** été exercés en HTTP dans ce rapport (backend arrêté). La cohérence repose sur **config + comptages BDD + contrats routes** existants.

### 2.4 Frontend — configuration réelle

| Fichier | Contenu |
|---------|---------|
| `frontend/.env` | **Fichier vide** |
| `frontend/.env.example` | `VITE_API_URL=http://localhost:8000/api/v1`, `VITE_USE_MOCKS=false` |

Comportement Vite avec `.env` vide :

- `VITE_API_URL` → repli code : `http://localhost:8000/api/v1` (`frontend/src/api/client.ts`) — **OK**.
- `VITE_USE_MOCKS` absent → `USE_MOCKS = true` (**mocks activés**), car seule la valeur littérale `false` désactive les mocks.

**Avertissement critique :** sans copier / renseigner `frontend/.env`, le SPA peut **ne pas appeler** Laravel malgré une base seedée.

*L’audit n’a pas modifié `.env` (consigne respectée).*

---

## 3. Services locaux minimum (économie RAM)

| Service | Nécessaire pour test storefront | Remarque |
|---------|----------------------------------|----------|
| **MySQL 8.4 Docker** (conteneur seul) | **Oui** | Déjà en place |
| **`php artisan serve`** (backend) | **Oui** | Port **8000** |
| **`npm run dev`** (frontend) | **Oui** | Port **5173** typique |
| Redis | **Non** (avec `.env` actuel) | Cache/queue/session en **database** |
| Worker `queue:work` | **Non** pour parcours synchrone | `QUEUE_CONNECTION=database` ; jobs non requis pour catalogue/panier/commande sync |
| Nginx / `frontend` / `backend` Compose | **Non** | Évite 3+ conteneurs supplémentaires |
| Stack Compose complète | **Non recommandé** | RAM ; MySQL seul suffit |

---

## 4. Compatibilité CORS, Sanctum, panier invité

| Sujet | Configuration | Compatibilité dev local |
|-------|---------------|------------------------|
| **CORS** | `paths`: `api/*` ; origines `http://localhost:5173`, `http://127.0.0.1:5173` ; `supports_credentials: true` | **OK** pour Vite sur 5173 |
| **Sanctum stateful** | `SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173` | **OK** (SPA + option cookie) |
| **Auth API** | Bearer token dans `localStorage` (`aurous-token`) | Flux principal documenté Phase 3.x |
| **Panier invité** | Routes `cart/*` **sans** `auth:sanctum` obligatoire ; en-tête `X-Cart-Token` | **OK** |
| **Fusion panier** | `POST /cart/merge` → `auth:sanctum` | Après login |
| **Sessions** | `SESSION_DRIVER=database` | Table `sessions` migrée ; pas de Redis requis |

---

## 5. Endpoints API à tester (après démarrage backend)

Base : `http://localhost:8000/api/v1`

### 5.1 Catalogue storefront (public)

| Méthode | Endpoint | Attendu post-seed |
|---------|----------|-------------------|
| GET | `/health` | `success: true` |
| GET | `/products` | `data` avec **14** items publiés (pagination possible) |
| GET | `/products/featured` | Sous-ensemble produits `is_featured` |
| GET | `/products/huile-argan-bio-pure` | Fiche + variantes |
| GET | `/categories` | **12** catégories |
| GET | `/categories/huiles-vegetales` | Arbre / détail |
| GET | `/brands` | Marque **AUROUS** |

### 5.2 Panier & livraison

| Méthode | Endpoint | Auth | Notes |
|---------|----------|------|-------|
| GET | `/cart` | Invité (`X-Cart-Token` après 1er usage) | Panier vide initialement |
| POST | `/cart/items` | Invité | `{"product":"huile-argan-bio-pure","quantity":1}` |
| GET | `/shipping/quote?country=MA` | Bearer et/ou `X-Cart-Token` | Options dont **`ma-standard`** |
| GET | `/shipping/methods?country=MA` | Public | Méthodes zone MA |

### 5.3 Compte (optionnel phase 2 navigateur)

| Méthode | Endpoint |
|---------|----------|
| POST | `/auth/register` |
| POST | `/auth/login` |
| GET | `/auth/me` |
| GET | `/countries` | 8 pays seedés |

### 5.4 Hors périmètre seed minimal

| Endpoint | Statut |
|----------|--------|
| Coupons (`/cart/coupon`) | Aucun coupon seedé → codes démo **absents** |
| Paiement | Pas de `PaymentMethodSeeder` → UI paiement peut être vide |
| CMS pages/menus | Pas de `CmsSeeder` → contenus CMS API vides ou pages statiques React seules |

---

## 6. Blocages et avertissements

| # | Sujet | Gravité | Détail |
|---|--------|---------|--------|
| 1 | **`frontend/.env` vide** | **Élevée** | Mocks probablement **ON** ; copier depuis `.env.example` requis avant test réel (sans le faire dans cet audit). |
| 2 | **Backend non démarré** (audit) | Info | API non validée en HTTP ; à refaire après `serve`. |
| 3 | **Images produit** | Moyenne | Seed référence `products/*.jpg` ; **aucun fichier** sous `backend/public/products/` trouvé → visuels **cassés** possibles, pas bloquant pour API/prix/stock. |
| 4 | **Admin / permissions** | Faible | Pas d’admin seedé ; back-office non testable sans `aurous:provision-admin`. |
| 5 | **Port 3306** | Faible | Conflit possible si XAMPP MariaDB + Docker MySQL ; `.env` actuel pointe Docker (`aurous` user) — vérifier si erreurs de connexion. |
| 6 | **`APP_KEY`** | — | Présent dans `.env` (non affiché) ; requis pour chiffrement session. |

---

## 7. Prochaines étapes — PowerShell (démarrage sûr)

**Ne pas** lancer `migrate:fresh`, `db:wipe`, ni seeders.

```powershell
# 1) MySQL Docker déjà actif — vérification optionnelle (lecture)
docker ps --filter "ancestor=mysql:8.4" --format "{{.Names}} {{.Status}}"

# 2) Backend (terminal 1)
Set-Location "C:\Users\hp\OneDrive\Desktop\Projet Aymen\backend"
php artisan config:clear
php artisan serve --host=127.0.0.1 --port=8000

# 3) Frontend (terminal 2) — après avoir aligné frontend/.env sur .env.example (manuel)
Set-Location "C:\Users\hp\OneDrive\Desktop\Projet Aymen\frontend"
npm run dev
```

**Smoke API (terminal 3, lecture seule) :**

```powershell
$base = "http://127.0.0.1:8000/api/v1"
Invoke-RestMethod "$base/health"
(Invoke-RestMethod "$base/products?per_page=50").meta
Invoke-RestMethod "$base/categories"
Invoke-RestMethod "$base/products/huile-argan-bio-pure"
```

**Devis livraison (nécessite panier) :**

```powershell
$headers = @{ "Content-Type" = "application/json" }
$cart = Invoke-RestMethod -Uri "$base/cart/items" -Method Post -Headers $headers -Body '{"product":"huile-argan-bio-pure","quantity":1}'
$token = $cart.data.token
if ($token) { $headers["X-Cart-Token"] = $token }
Invoke-RestMethod -Uri "$base/shipping/quote?country=MA" -Headers $headers
```

---

## 8. Plan de test navigateur séquentiel (recommandé, non exécuté)

1. **Prérequis manuel :** remplir `frontend/.env` comme `.env.example` (`VITE_USE_MOCKS=false`, `VITE_API_URL=http://localhost:8000/api/v1`) ; redémarrer `npm run dev`.
2. **Réseau :** DevTools → vérifier requêtes vers `localhost:8000/api/v1`, **pas** de données mock.
3. **Accueil / Shop :** lister produits ; compter visibilité des **14** références.
4. **PDP :** ouvrir `huile-argan-bio-pure` ; variantes et prix ; accepter images manquantes.
5. **Panier invité :** ajouter article ; F5 ; quantité conservée (`X-Cart-Token`).
6. **Inscription / login :** compte nouveau (rôle `customer` seedé) ; fusion panier.
7. **Checkout :** adresse MA ; devis livraison avec **ma-standard** / **pickup-agadir**.
8. **Commande :** création commande (sans paiement réel) ; historique compte.
9. **Coupons :** tenter un code → échec attendu (non seedé).

---

## 9. Synthèse

| Critère | État |
|---------|------|
| BDD MySQL 8.4.13 + seed storefront | **OK** |
| Laravel config Windows + MySQL Docker | **OK** |
| CORS / Sanctum / panier invité | **OK** (théorique, aligné config) |
| Front API mode réel | **WARN** — `.env` vide → mocks |
| API HTTP vérifiée dans cet audit | **Non** (serveur arrêté) |
| Images / CMS / admin / paiements | **Partiel** ou absent |
| Test navigateur | **Non réalisé** |

---

*Rapport d’audit lecture seule — aucune donnée modifiée.*