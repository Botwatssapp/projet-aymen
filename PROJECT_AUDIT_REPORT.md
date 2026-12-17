# PROJECT_AUDIT_REPORT — AUROUS

**Date d’audit :** 27 novembre 2026  
**Périmètre :** dépôt `Projet Aymen` (backend Laravel 12, frontend React/Vite, Docker, CI)  
**Méthode :** lecture du code source, inventaire des routes API, exécution de builds/tests locaux. Aucune modification du code applicatif.  
**Auditeur :** analyse automatisée assistée (architecture, QA, sécurité).

---

## 1. Executive Summary

AUROUS est une **plateforme e-commerce premium** dédiée aux soins à base d’huile d’argan marocaine. Le dépôt contient un **socle technique solide** : monolithe Laravel modulaire (14 domaines métier, ~60 migrations, ~57 routes API publiques documentées), une SPA React riche (35+ parcours client et admin en UI, i18n FR/EN/AR), Docker Compose et une CI GitHub Actions.

**État réel du produit :** le projet est une **démo fonctionnelle / MVP avancé**, pas une application e-commerce **production-ready**. Le frontend tourne par défaut en **mode mocks** (`VITE_USE_MOCKS=true`) et la majorité des parcours (panier, commande, admin, blog, contact, newsletter) **ne consomment pas l’API** tant que ce mode est actif. Même avec les mocks désactivés, des **incompatibilités de contrat** entre front et API (enveloppe JSON, noms de champs, endpoints manquants, panier local vs panier serveur) empêchent un flux bout-en-bout fiable sans travail d’intégration significatif.

**Points forts :** architecture domain-driven cohérente, schéma BDD complet, API catalogue/panier/auth testée (11 tests PHPUnit), design system luxe marocain, build frontend vert.

**Risques critiques :** **espace admin non protégé**, **intégration front/back incomplète**, **aucune API admin**, **formulaire checkout collectant des champs carte** (risque PCI si mal branché), **`.gitignore` racine vide**, mots de passe seed faibles documentés.

**Verdict global :** **6/10** — excellente fondation architecturale et UI ; intégration, admin opérationnel, paiements réels, sécurisation admin et tests front **à finaliser** avant toute mise en production.

---

## 2. Project Purpose and Description

### Objectif

Vendre en ligne des produits naturels marocains (argan pur, cosmétique, soins corps/visage/cheveux, coffrets) avec une image **luxe / héritage marocain**, multilingue et multidevise (MAD par défaut côté seed).

### Utilisateurs cibles

| Persona | Besoin |
|---------|--------|
| **Client B2C** | Découvrir, filtrer, acheter, suivre commandes, avis, wishlist |
| **Staff (admin / manager)** | Catalogue, stocks, commandes, clients, promotions, CMS (spécification cible) |
| **Visiteur** | Contenu éditorial (blog, heritage), contact, FAQ |

### Parcours nominal (intention produit)

```mermaid
flowchart LR
  A[Visiteur SPA] --> B[Catalogue API]
  B --> C[Panier serveur]
  C --> D[Commande + adresses]
  D --> E[Paiement PSP]
  E --> F[Expédition + notifications]
  F --> G[Compte client]
```

**État actuel :** le parcours côté navigateur passe surtout par **état local Zustand** + **données mockées** ; le backend expose déjà catalogue, panier invité (`X-Cart-Token`), commandes **utilisateur authentifié uniquement**, et paiements **stub**.

---

## 3. Technologies and Architecture

### Stack (vérifié dans le dépôt)

| Couche | Technologie | Version / note |
|--------|-------------|----------------|
| Backend | PHP, Laravel | ^8.2, Laravel ^12 |
| Auth API | Laravel Sanctum | ^4 |
| BDD (dev) | SQLite | `database.sqlite` |
| BDD (prod/Docker) | MySQL 8.4 | via compose |
| Cache/queue (cible) | Redis | compose + `.env.example` |
| Frontend | React, TypeScript, Vite | 19, TS 6, Vite 8 |
| Styles | Tailwind CSS | v4 |
| État client | Zustand, TanStack Query | persist panier/auth |
| i18n | i18next | fr (défaut), en, ar (RTL) |
| Conteneurs | nginx, php-fpm, Node | `docker-compose.yml` |
| CI | GitHub Actions | PHPUnit + `npm run build` |

### Architecture backend

- **Monolithe modulaire** : `app/Domains/{Auth,Users,Catalog,Inventory,Cart,Orders,Payments,Shipping,Reviews,Promotions,Notifications,CMS,Media,Analytics}/`
- **Passerelle API** : préfixe `/api/v1`, middleware `ForceJsonResponse`, `CorrelationId`, `SecurityHeaders`, rate limits (`auth`, `checkout`, `webhooks`)
- **Chargement des routes** : `DomainServiceProvider` agrège `app/Domains/*/Routes/*.php`
- **Réponse JSON** : enveloppe `{ success, data, message }` via `App\Support\ApiResponse`

### Architecture frontend

- SPA avec **lazy routes**, layouts `StoreLayout`, `AuthLayout`, `AccountLayout`, `AdminLayout`
- Couche `src/api/*` avec bascule **mock / live** via `USE_MOCKS`
- Composants UI partagés (`src/components/ui`, `src/components/features`)

### Problèmes architecturaux

| Problème | Impact | Priorité |
|----------|--------|----------|
| **Deux sources de vérité panier/commande** (Zustand vs `CartService` Laravel) | Commandes API impossible sans resynchroniser le panier serveur | Critique |
| **Pas de couche BFF** : le front doit comprendre l’enveloppe API et tokens panier | Intégration fragile | Haute |
| **Domaine admin absent côté API** (0 route admin) alors que l’UI admin existe | Impossible d’exploiter le back-office | Critique |
| **Paiements stub** (Stripe génère des IDs fictifs, pas de `stripe/stripe-php`) | Aucun encaissement réel | Critique |

---

## 4. Complete Feature Inventory

Légende : ✅ Fonctionnel (vérifié) · 🟡 Partiel · 🔴 Cassé / non branché · ⬜ Manquant · ⚪ Présent mais redondant

| Domaine | Fonctionnalité | Classification | Preuve / commentaire |
|---------|----------------|----------------|----------------------|
| **Auth** | Register / login / logout / me | 🟡 | Backend testé ; front envoie `firstName` vs `first_name` si API live |
| **Auth** | Forgot / reset password | 🟡 | API existe ; front mock par défaut |
| **Auth** | Email verification | ⬜ | Champ DB présent, flux non imposé |
| **Auth** | RBAC permissions | 🟡 | Seeders + modèle ; presque aucune route `permission:` |
| **Catalogue** | Liste / détail / filtres produits | ✅ / 🟡 | API + tests ; front mock + endpoints `/featured`, `/related` **absents** API |
| **Catalogue** | Traductions produits | 🟡 | Table `product_translations` ; exposée partiellement |
| **Catalogue** | Recherche MySQL | ✅ | `ProductQueryService` + filtre query |
| **Inventaire** | Stock / réservations / mouvements | 🟡 | Services + migrations ; pas de UI admin branchée |
| **Panier** | API panier invité + token | ✅ | Tests feature cart |
| **Panier** | UI panier | 🔴 | `store/cart.ts` 100 % local, n’appelle pas `/cart` |
| **Wishlist** | API (auth) | 🟡 | Routes existent |
| **Wishlist** | UI | 🔴 | `store/wishlist.ts` local uniquement |
| **Commandes** | Création depuis panier serveur | 🟡 | `OrderService::createFromCart` ; **auth obligatoire** sur routes |
| **Commandes** | Checkout UI | 🔴 | `createOrder` mock ou POST payload incompatible |
| **Commandes** | Invité checkout | ⬜ / 🔴 | Spécification COD ; API exige `auth:sanctum` |
| **Paiements** | Stripe / PayPal / CMI | 🟡 | Classes gateway ; **pas d’appels PSP réels** |
| **Paiements** | Webhooks | 🟡 | Route + idempotence prévue ; signatures partiellement stub |
| **Expédition** | Zones / méthodes / quote | 🟡 | API `shipping/*` ; checkout front calcule en local |
| **Avis** | API produit par slug | 🟡 | Backend OK |
| **Avis** | Upload images | 🟡 | Migration `review_images` ; UI limitée |
| **Promotions** | Coupons validate + panier | 🟡 | Backend ; front codes promo **hardcodés** dans Zustand |
| **CMS** | Posts / pages / menus API | 🟡 | Seeder + controllers |
| **CMS** | Blog UI | 🟡 | Mock `content.ts` si `USE_MOCKS` |
| **Contact / Newsletter** | Formulaires | 🔴 | Front appelle `/contact`, `/newsletter` — **routes inexistantes** |
| **Compte** | Dashboard, profil, adresses | 🟡 | UI + garde auth ; API `/account/*` vs chemins front `/addresses` |
| **Admin** | Dashboard KPI, listes | 🔴 | `src/data/admin.ts` mock ; **aucune protection route** |
| **Admin** | CRUD produits, commandes, rôles | ⬜ | Non exposé API |
| **Analytics** | Track events | 🟡 | `POST /analytics/events` **sans auth** (abus possible) |
| **Media** | Upload admin | 🟡 | `permission:media.manage` ; pas d’UI upload réelle |
| **SEO** | Meta par page, sitemap, JSON-LD | ⬜ | Seulement meta statique `index.html` |
| **i18n / RTL** | FR / EN / AR | ✅ | Fichiers i18n + bascule `dir` (vérifié structure) |
| **Docker** | Stack complète | 🟡 | Fichiers présents ; **non exécuté** sur machine d’audit (Docker indisponible précédemment) |
| **CI/CD** | Tests + build | ✅ | Workflows présents ; build CI avec mocks |
| **Tests E2E front** | Vitest / RTL | ⬜ | Aucune config `vitest` dans `package.json` |

---

## 5. Working Features

### Backend (vérifié par tests le 27/11/2026)

- `php artisan test` : **11 tests, 46 assertions, 100 % OK**
  - Health `/api/v1/health` et `/up`
  - Auth register, login, me
  - Catalogue index + show by slug (données seedées)
  - Panier invité : ajout + totaux
- `php artisan route:list --path=api/v1` : **57 routes** (catalogue, panier, auth, commandes, paiements, CMS, etc.)
- Migrations : **~60 fichiers** couvrant le schéma cible (produits, variants, inventaire, commandes, paiements, CMS…)
- Seeders : rôles, permissions, admin/manager/client, catalogue (~14 produits), zones livraison, coupons, etc.

### Frontend (vérifié par build le 27/11/2026)

- `npm run build` : **succès** (tsc + vite, code splitting)
- `npm run lint` (oxlint) : **0 erreur**, 8 avertissements
- Parcours UI rendus : home luxe, boutique, PDP, panier, checkout multi-étapes, compte, blog, pages légales, admin dark theme
- i18n trois langues ; design cohérent avec maquettes (`docs/design/`)

---

## 6. Incomplete and Broken Features

### Intégration front ↔ API (si `VITE_USE_MOCKS=false`)

| Issue | Fichiers | Priorité |
|-------|----------|----------|
| Client Axios lit `response.data` comme payload métier, pas `response.data.data` | `frontend/src/api/*.ts` | Critique |
| Inscription : `firstName` / `lastName` vs `first_name` / `last_name` + `password_confirmation` manquant | `auth.ts`, `Register.tsx` vs `RegisterRequest` | Critique |
| Produits : appels `/products/featured`, `/products/{slug}/related`, reviews par `productId` | `products.ts` vs `ProductController` | Haute |
| Commandes : POST body checkout plat vs `StoreOrderRequest` + panier serveur | `orders.ts`, `Checkout.tsx` | Critique |
| Adresses : `GET /addresses` vs `GET /account/addresses` | `orders.ts` | Haute |
| Contact / newsletter : endpoints inexistants | `content.ts` | Haute |
| Avis utilisateur : `GET /me/reviews` inexistant | `content.ts` | Moyenne |

### Fonctionnel métier

| Issue | Priorité |
|-------|----------|
| Commandes API réservées aux utilisateurs connectés — pas de guest checkout | Haute |
| Panier et wishlist frontend non synchronisés avec API | Critique |
| Paiement : UI collecte numéro de carte ; backend prévoit Stripe.js / pas de PAN | Critique (PCI) |
| Admin accessible sans login ni rôle | Critique |

---

## 7. Bugs and Technical Issues

| # | Description | Impact | Priorité | Composant | Solution recommandée |
|---|-------------|--------|----------|-----------|----------------------|
| B1 | Mode mock activé par défaut masque les régressions d’intégration | Fausse impression de produit fini | Haute | `frontend/.env.example` | CI job avec `VITE_USE_MOCKS=false` + tests contrat |
| B2 | Incohérence enveloppe API | Toutes les requêtes live échouent silencieusement ou renvoient des formes incorrectes | Critique | `api/client.ts` | Intercepteur `data.success ? data.data : throw` |
| B3 | Double modèle panier | Stock backend non décrémenté au checkout UI | Critique | `store/cart.ts`, `CartService` | Adapter hooks panier à l’API + `X-Cart-Token` |
| B4 | Coupons front vs back | Validation serveur ignorée | Moyenne | `store/cart.ts` | Appeler `POST /cart/coupon` |
| B5 | Routes API produits « featured / related » manquantes | Erreurs 404 home/PDP en mode live | Haute | `Catalog/Routes` | Implémenter ou retirer appels front |
| B6 | `fetchAddresses` mauvais chemin | 404 compte | Haute | `api/orders.ts` | `/account/addresses` + mapping resource |
| B7 | Auth logout non appelé côté API | Tokens révoqués seulement côté client | Moyenne | `store/auth.ts` | `POST /auth/logout` |
| B8 | TypeScript `baseUrl` déprécié TS 7 | Build future breakage | Faible | `tsconfig.app.json` | Migration chemins ou `ignoreDeprecations` (déjà partiel) |
| B9 | `.gitignore` racine **vide** | Risque commit `node_modules`, secrets racine | Haute | `/.gitignore` | Remplir (backend/frontend ont leurs propres ignores) |
| B10 | Seed password `password` pour tous comptes | Compromission immédiate si seed en prod | Critique | `AdminUserSeeder.php` | Variable env + mot de passe fort |
| B11 | Docker / déploiement | Non validé localement lors de cet audit | Moyenne | `docker-compose.yml` | Test `compose up` + doc runbook |
| B12 | Passerelle Stripe simule `pi_*` sans HTTP Stripe | Paiements factices | Critique | `StripeGateway.php` | SDK + PaymentIntent réel |

---

## 8. Security Findings

| # | Finding | Sévérité | Fichiers | Recommandation |
|---|---------|----------|----------|----------------|
| S1 | **Admin SPA sans contrôle d’accès** (route `/admin` publique) | Critique | `AdminLayout.tsx`, `routes/index.tsx` | Garde `auth` + rôle `admin`/`manager` |
| S2 | **Champs carte dans le DOM checkout** (même si non envoyés en mock) | Haute | `Checkout.tsx` | Stripe Elements / hosted fields uniquement |
| S3 | **`POST /analytics/events` sans authentification** | Moyenne | `Analytics/Routes/api.php` | Throttle strict + option auth ou clé site |
| S4 | **RBAC peu appliqué** (seul `media.manage` sur routes) | Haute | Domain routes | Middleware `permission:` sur mutations futures |
| S5 | **CORS `supports_credentials: true`** + origines locales | Faible (dev) | `config/cors.php` | Restreindre origines en prod |
| S6 | **Tokens Sanctum en localStorage** | Moyenne | `api/client.ts` | Documenter risque XSS ; considérer cookies httpOnly + Sanctum SPA |
| S7 | **Mots de passe démo en seed** | Haute (si déployé tel quel) | `AdminUserSeeder` | Désactiver seed admin en prod |
| S8 | **Fichier `backend/.env` présent localement** | Info | (non exposé dans ce rapport) | S’assurer qu’il n’est jamais versionné (backend `.gitignore` OK) |
| S9 | **Webhooks paiement** : vérification signature Stripe simplifiée | Moyenne | `StripeGateway.php` | Utiliser `Stripe\Webhook::constructEvent` |

**Non vérifié lors de cet audit :** scan de dépendances (`composer audit` / `npm audit`), pentest, configuration TLS production.

---

## 9. UI/UX Findings

### Points positifs

- Identité visuelle **luxe marocaine** cohérente (or, crème, brun profond)
- Hiérarchie typographique Playfair / Poppins / Cairo
- Skip link « Aller au contenu principal », navigation claire, lazy loading
- États chargement (`LoadingSpinner`, skeletons partiels), 404/500/maintenance
- RTL supporté via i18n (structure)

### Problèmes

| Issue | Impact | Priorité |
|-------|--------|----------|
| Parcours checkout affiche saisie carte « classique » | Confiance / conformité PCI | Haute |
| Admin : données fictives (KPI, stock) | Trompe l’opérateur | Haute |
| Pas de page résultats recherche dédiée (recherche via overlay → boutique) | Découvrabilité | Moyenne |
| Pas de meta dynamiques par route (partage social pauvre) | SEO / marketing | Haute |
| Quick view produit non implémenté | Spec non atteinte | Basse |
| Stats home « 100% / MAD / 48h » : libellés de confiance parfois ambigus | Clarté | Faible |

**Responsive / accessibilité :** structure mobile-first plausible ; **audit WCAG complet non exécuté** (pas d’outils axe/lighthouse dans cet audit).

---

## 10. Performance Issues

| Topic | État | Note |
|-------|------|------|
| Build frontend | Bon | Chunks par route, bundle principal ~361 kB gzip ~111 kB |
| Images produit | 🟡 | Placeholders CSS (`ProductImage`), pas d’optimisation WebP/AVIF pipeline |
| API N+1 | Non audité | Eloquent avec `with()` sur plusieurs controllers — revue requise |
| Cache Redis | Config présente | Utilisation réelle non mesurée en dev SQLite |
| Search | MySQL LIKE | Acceptable MVP ; Elasticsearch/Meilisearch non implémenté (comme prévu) |

---

## 11. Missing Features (vs cahier des charges initial)

**Critiques pour un e-commerce réel :**

- API et UI **administration complète** (CRUD produits, commandes, stocks, RBAC UI)
- **Intégration paiement réelle** (Stripe.js, PayPal, CMI, webhooks prod)
- **Checkout invité** ou inscription obligatoire (décision produit + implémentation)
- **Synchronisation panier / wishlist** persistants serveur
- **Emails transactionnels** (queues configurables mais flux non validé)
- **SEO** : sitemap, robots, Open Graph par page, JSON-LD Product/Organization
- **Tests frontend** et tests API commandes/paiements/permissions
- **OpenAPI/Swagger** (prévu architecture, absent)

**Haute priorité :**

- Contact, newsletter, FAQ dynamiques via CMS
- Vérification email, limitation login renforcée côté front
- Upload médias produits réel + CDN
- Suivi colis connecté aux `shipments`

**Moyenne / basse :**

- Quick view, infinite scroll boutique, SMS/WhatsApp, Elasticsearch

---

## 12. Recommended Improvements

Voir section **15. Prioritized Action Plan** pour la synthèse exécutable.

Axes transverses :

1. **Contrat API unique** : intercepteur Axios + types partagés (OpenAPI ou package TS généré).
2. **Feature flags** : `USE_MOCKS` false en staging obligatoire.
3. **Panier source unique** : soit 100 % API, soit documenter clairement le mode dégradé.
4. **Sécuriser admin** avant tout déploiement public.
5. **Étendre PHPUnit** : commandes, coupons, paiements, policies, permissions.

---

## 13. Testing Results

Exécutés le **27 novembre 2026** sur l’environnement Windows de développement :

| Check | Commande | Résultat |
|-------|----------|----------|
| Backend unit/feature | `php artisan test` | **PASS** — 11 tests, 46 assertions, ~4,7 s |
| Frontend production build | `npm run build` | **PASS** — tsc + vite ~1,8 s |
| Frontend lint | `npm run lint` (oxlint) | **PASS avec 8 warnings** (hooks, react-hook-form) |
| Frontend unit/integration | — | **Non exécuté** (aucun framework de test configuré) |
| E2E | — | **Non exécuté** |
| Docker compose | — | **Non vérifié** (non lancé lors de cet audit) |
| API live curl login | — | **Non vérifié** (serveur non démarré au moment du test) |
| Lighthouse / a11y automatisé | — | **Non exécuté** |

---

## 14. Prioritized Action Plan

### Critique (immédiat)

1. Protéger routes `/admin` (auth + rôle + éventuellement sous-domaine).
2. Implémenter couche client API (enveloppe `success/data`) et corriger payloads auth/commandes/adresses.
3. Remplacer saisie carte checkout par intégration PSP ; ne jamais poster PAN au backend.
4. Brancher panier UI sur API + token invité ; créer commande depuis panier serveur.
5. Compléter `.gitignore` racine ; revoir secrets et seeds avant tout déploiement.
6. Désactiver ou fortifier comptes seed en production.

### Haute priorité

7. Créer **API admin** (produits, commandes, stocks) avec `permission:*`.
8. Aligner endpoints front (featured, related, contact, newsletter) ou retirer appels.
9. Auth logout serveur + mapping `UserResource` ↔ type `User` front.
10. Tests API : commande, paiement webhook, coupon, review policy.
11. CI : job intégration `VITE_USE_MOCKS=false` contre SQLite.
12. SEO de base (react-helmet-async ou SSR ultérieur, sitemap Laravel).

### Priorité moyenne

13. Guest checkout **ou** funnel inscription obligatoire avant paiement.
14. Blog/CMS 100 % API ; retirer mocks statiques progressivement.
15. Valider Docker + worker queue + mails (Mailhog en dev).
16. Durcir analytics (auth/rate limit).

### Priorité basse

17. Quick view, animations polish, audit WCAG complet.
18. SDK Stripe/PayPal réels, monitoring Sentry.

---

## 15. Overall Project Assessment

| Critère | Note | Commentaire |
|---------|------|-------------|
| Architecture backend | 8/10 | Modulaire, évolutif, schéma riche |
| API client & couverture tests back | 5/10 | Bon début ; domaines critiques non testés |
| Frontend UX / design | 8/10 | Niveau marque premium |
| Intégration end-to-end | 3/10 | Mocks par défaut + incompatibilités contrat |
| Sécurité | 4/10 | Fondations OK ; admin ouvert, PCI checkout |
| Opérationnel / DevOps | 6/10 | Docker/CI présents ; deploy stub |
| Conformité cahier initial | 45–55 % | UI large ; back-office et paiements loin du « production-ready » |

**Conclusion :** AUROUS est un **excellent prototype technique et visuel** pour une marque luxe, avec un backend prêt à porter la logique métier. Pour une mise en production, la priorité absolue est **l’intégration réelle front-back**, la **sécurisation de l’admin**, et les **paiements conformes PCI**. Aucune correction de code n’a été appliquée dans le cadre de cet audit.

---

## Annexe A — Inventaire structurel

| Métrique | Valeur (comptage 27/11/2026) |
|----------|----------------------------|
| Fichiers sous `backend/app/Domains` | ~143 |
| Fichiers `frontend/src` | ~110 |
| Migrations | 60 |
| Routes API v1 | 57 |
| Pages React (lazy) | 35+ |

## Annexe B — Comptes de démonstration (seed)

| Email | Rôle | Mot de passe seed |
|-------|------|-------------------|
| admin@aurous.com | admin | `password` |
| manager@aurous.com | manager | `password` |
| client@aurous.com | customer | `password` |

*À changer avant toute exposition réseau.*

---

*Fin du rapport — `PROJECT_AUDIT_REPORT.md`*