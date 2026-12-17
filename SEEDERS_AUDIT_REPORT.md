# AUROUS — Audit des seeders Laravel

**Périmètre :** lecture statique du code uniquement.  
**Aucune exécution** de `db:seed`, `migrate:fresh`, `db:wipe`, ni modification de base.

---

## 1. Chaîne d’appel (`DatabaseSeeder`)

Ordre fixe dans `backend/database/seeders/DatabaseSeeder.php` :

| # | Seeder | Rôle |
|---|--------|------|
| 1 | `RolesSeeder` | Rôles système |
| 2 | `PermissionsSeeder` | Permissions + liaison admin / manager |
| 3 | `AdminUserSeeder` | Compte admin + client démo (tests) |
| 4 | `CountrySeeder` | Pays + villes MA |
| 5 | `WarehouseSeeder` | Entrepôts |
| 6 | `CategorySeeder` | Arborescence catégories |
| 7 | `CatalogSeeder` | Marque, attributs, produits, stocks, images |
| 8 | `ShippingSeeder` | Zones et méthodes de livraison |
| 9 | `PaymentMethodSeeder` | Moyens de paiement (CMI, Stripe, PayPal) |
| 10 | `PromotionSeeder` | Coupons + promotion campagne |
| 11 | `CmsSeeder` | Pages, blog, menus |

**Factories :** aucune utilisation dans les seeders (`Factory::` / `factory()` absents). Données **100 % déclaratives** dans les classes.

**Tests :** `tests/TestCase.php` définit `$seed = true` et `DatabaseSeeder::class` — les tests PHPUnit exécutent **toute la chaîne** sur SQLite `:memory:` (hors de ce rapport d’exécution manuelle).

---

## 2. Détail par seeder

### 2.1 `RolesSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `roles` |
| **Enregistrements** | 3 rôles : `admin`, `manager`, `customer` (slugs `Role::ADMIN`, etc.) |
| **Idempotence** | Oui — `updateOrCreate` sur `slug` |
| **Démo** | Référentiel métier (pas des comptes utilisateurs) |

### 2.2 `PermissionsSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `permissions`, `permission_role` (pivot) |
| **Enregistrements** | ~22 permissions (catalogue, stocks, commandes, paiements, livraison, avis, promos, CMS, médias, users, analytics) |
| **Effet** | **Sync** : admin reçoit toutes les permissions ; manager reçoit un sous-ensemble (`MANAGER_PERMISSIONS`) |
| **Idempotence** | Partielle — permissions upsertées par `slug` ; **re-exécution réinitialise** les liaisons rôle↔permission via `sync()` (pas de doublons, mais écrasement du pivot) |
| **Prérequis** | `RolesSeeder` (rôles admin/manager doivent exister) |

### 2.3 `AdminUserSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `users`, `user_profiles`, `role_user` |
| **Administrateur** | **Conditionnel** — créé uniquement si `AUROUS_ADMIN_EMAIL` **et** `AUROUS_ADMIN_PASSWORD` sont définis et non vides dans l’environnement |
| **Comportement admin** | `User::updateOrCreate` sur l’email ; **met à jour le mot de passe** (hash) à chaque passage si les variables sont présentes |
| **Production** | Si `APP_ENV` **n’est pas** `local` ni `testing` : **ne crée pas** d’admin si un utilisateur avec rôle admin existe déjà |
| **Blocage** | Si un compte **client** existe déjà avec le même email (sans rôle admin) → **aucune** promotion admin |
| **Client démo** | Uniquement si `APP_ENV === 'testing'` ; email `AUROUS_DEMO_CLIENT_EMAIL` (défaut `client@aurous.test`) |
| **Idempotence** | Upsert par email ; **mot de passe réécrit** à chaque seed si variables présentes (local/testing) |

**Alternative recommandée pour l’admin en prod :** commande `php artisan aurous:provision-admin` (mot de passe saisi / validé, pas dans le dépôt).

### 2.4 `CountrySeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `countries`, `cities` |
| **Enregistrements** | 8 pays (MA, FR, BE, ES, CH, CA, US, AE) ; 8 villes marocaines (MA uniquement) |
| **Idempotence** | Oui — `updateOrCreate` sur `iso2` / `(country_id, slug)` |

### 2.5 `WarehouseSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `warehouses` |
| **Enregistrements** | 2 entrepôts : `AGA-01` (défaut), `CAS-01` |
| **Idempotence** | Oui — `updateOrCreate` sur `code` |
| **Dépendance** | `CatalogSeeder` lit l’entrepôt `is_default = true` |

### 2.6 `CategorySeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `categories` |
| **Enregistrements** | 6 catégories racine + 6 sous-catégories (12 au total) — cosmétique / argan |
| **Idempotence** | Oui — `updateOrCreate` sur `slug` ; recalcule parent/depth/SEO |

### 2.7 `CatalogSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `brands`, `attributes`, `attribute_values`, `products`, `product_categories`, `product_variants`, `inventories`, `warehouse_stocks`, `product_images`, `product_attributes`, `product_translations` |
| **Enregistrements** | 1 marque **AUROUS** ; 4 attributs (contenance, type de peau, certification, texture) + valeurs ; **15 produits** publiés (slugs dont `huile-argan-bio-pure`, coffrets, hammam, etc.) ; variantes SKU `AUR-*` ; stocks numériques ; chemins d’images **sans fichiers réels** (`products/...jpg`) |
| **Idempotence** | Majoritairement oui (`updateOrCreate` sur slug/sku) ; **`categories()->sync`** et **`published_at`** basé sur `now()->subDays(...)` → **dates de publication peuvent bouger** à chaque seed |
| **Dépendances** | `CategorySeeder`, `WarehouseSeeder` (entrepôt défaut) |

### 2.8 `ShippingSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `shipping_zones`, `shipping_methods` |
| **Enregistrements** | 3 zones (`MA`, `EU`, `INTL`) ; 6 méthodes (`pickup-agadir`, `ma-standard`, `ma-express`, `eu-standard`, `eu-express`, `intl-standard`) |
| **Idempotence** | Oui — `updateOrCreate` sur zone `code` et `(zone, method code)` |

### 2.9 `PaymentMethodSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `payment_methods` |
| **Enregistrements** | 3 méthodes : `cmi` (défaut), `stripe-card`, `paypal` — passerelles **sans clés API** (config JSON minimale) |
| **Idempotence** | Oui — `updateOrCreate` sur `code` |

### 2.10 `PromotionSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `coupons`, `promotions`, pivots catégories/produits |
| **Enregistrements** | 3 coupons : `BIENVENUE10`, `ARGAN50`, `LIVRAISONOFFERTE` ; 1 promotion `rituel-hammam-printemps` liée à catégorie + 2 produits |
| **Idempotence** | Upsert sur `code` / `slug` ; **`starts_at` / `ends_at` ancrés sur `now()`** → fenêtres **décalées** à chaque exécution |
| **Dépendances** | `CategorySeeder`, `CatalogSeeder` (slugs produits/catégorie) |

### 2.11 `CmsSeeder`

| Élément | Détail |
|---------|--------|
| **Tables** | `pages`, `post_categories`, `tags`, `posts`, `post_tag`, `menus`, `menu_items` |
| **Enregistrements** | 5 pages légales/institutionnelles ; 3 catégories blog ; 6 tags ; **4 articles** ; menu header (6 entrées + sous-menus) ; menu footer (5 liens) |
| **Auteur des posts** | Cherche **`admin@aurous.com`** en dur — **pas** l’email `AUROUS_ADMIN_*` ni `admin@aurous.test` (PHPUnit) → **`user_id` peut rester `null`** si seul le seeder tests a tourné |
| **Idempotence** | Upsert sur slugs ; `published_at` relatif à `now()` sur pages/posts |

---

## 3. Réponses aux questions clés

### 3.1 Compte administrateur ?

| Contexte | Résultat |
|----------|----------|
| `php artisan db:seed` complet en **local** | Admin **seulement** si `AUROUS_ADMIN_EMAIL` + `AUROUS_ADMIN_PASSWORD` dans `.env` |
| **Production** | Même variables + garde-fou « pas d’admin existant » ; sinon skip |
| **PHPUnit** | Admin `admin@aurous.test` via `phpunit.xml` (hors seed manuel) |
| Sans variables dans `.env` | **Aucun** admin créé par `AdminUserSeeder` |

### 3.2 Mots de passe codés en dur ?

| Source | Mot de passe |
|--------|----------------|
| `AdminUserSeeder` (admin) | **Aucun** — uniquement `env('AUROUS_ADMIN_PASSWORD')` |
| `AdminUserSeeder` (client démo) | **Fallback** `SecretClient123!` si `AUROUS_DEMO_CLIENT_PASSWORD` absent — **uniquement `APP_ENV=testing`** |
| `phpunit.xml` | `SecretAdmin123!` / `SecretClient123!` — **tests uniquement**, pas exécutés par `db:seed` manuel |
| Autres seeders | Aucun mot de passe |

`.env.example` commente `AUROUS_ADMIN_*` sans valeurs par défaut actives.

### 3.3 Idempotence (relançable) ?

| Niveau | Verdict |
|--------|---------|
| Rôles, pays, entrepôts, catégories, catalogue (structure), shipping, paiements | **Oui** — clés métier stables |
| Permissions | Oui sur définitions ; **sync** pivot à chaque fois |
| Admin (si env défini) | Upsert mais **ré-hash le mot de passe** |
| Promotions / CMS dates | **Non strict** — horodatages recalculés avec `now()` |
| Pivot promotions / catégories produits | `sync` — idempotent sans doublons |

**Risque modéré** en relançant sur une base **déjà peuplée en production** : pas de `truncate`, mais **écrasement** de champs seedés et dates mobiles.

### 3.4 Données démo / test ?

| Type | Contenu |
|------|---------|
| Catalogue | Marque fictive AUROUS, prix MAD, stocks élevés, images référencées mais non seedées sur disque |
| Coupons | Codes promotionnels de démonstration |
| CMS | Textes marketing / légaux de démo |
| Utilisateurs | Admin (env) + client démo (**tests seulement**) |

L’ensemble `DatabaseSeeder` vise un **environnement de démonstration développement**, pas un catalogue vide minimal.

### 3.5 Impact sur une base **production** ?

| Facteur | Évaluation |
|---------|------------|
| Commande `php artisan db:seed` sur `APP_ENV=production` | **Dangereux si utilisé tel quel** : injecte ou met à jour **tout le catalogue démo**, coupons, CMS, méthodes de paiement |
| Pas de `migrate:fresh` dans les seeders | Les seeders **n’effacent pas** les tables |
| Admin en prod | Peut créer un admin **si** variables présentes et **aucun** admin existant |
| Client démo | **Non** en production |

**Recommandation production :** ne **jamais** lancer `DatabaseSeeder` en bloc ; utiliser des seeders ciblés ou l’import métier ; admin via `aurous:provision-admin`.

### 3.6 Seeders nécessaires pour le **storefront** (catalogue réel)

Fonctionnellement, pour une boutique navigable + panier + checkout API :

| Priorité | Seeder | Justification |
|----------|--------|----------------|
| **Obligatoire** | `RolesSeeder` | Rôle `customer` à l’inscription |
| **Obligatoire** | `CategorySeeder` | Navigation / filtres |
| **Obligatoire** | `WarehouseSeeder` | Stocks entrepôt par défaut (`CatalogSeeder`) |
| **Obligatoire** | `CatalogSeeder` | Produits, variantes, inventaires |
| **Fortement conseillé** | `ShippingSeeder` | Devis livraison checkout (`ma-standard`, etc.) |
| **Conseillé** | `CountrySeeder` | Pays / villes (adresses, zones livraison) |
| **Optionnel storefront** | `PaymentMethodSeeder` | Affichage moyens de paiement (passerelles encore à brancher) |
| **Optionnel** | `PromotionSeeder` | Coupons / campagnes démo |
| **Optionnel** | `CmsSeeder` | Pages, blog, menus (souvent gérés en contenu) |
| **Back-office** | `PermissionsSeeder` | Admin / manager |
| **Comptes** | `AdminUserSeeder` ou `aurous:provision-admin` | Accès admin uniquement |

**Minimum catalogue boutique (données démo AUROUS)** — ordre respecté :

```text
php artisan db:seed --class=Database\Seeders\RolesSeeder
php artisan db:seed --class=Database\Seeders\CountrySeeder
php artisan db:seed --class=Database\Seeders\WarehouseSeeder
php artisan db:seed --class=Database\Seeders\CategorySeeder
php artisan db:seed --class=Database\Seeders\CatalogSeeder
php artisan db:seed --class=Database\Seeders\ShippingSeeder
```

Pour **checkout + coupons démo** ajouter :

```text
php artisan db:seed --class=Database\Seeders\PaymentMethodSeeder
php artisan db:seed --class=Database\Seeders\PromotionSeeder
```

Pour **contenu éditorial démo** :

```text
php artisan db:seed --class=Database\Seeders\CmsSeeder
```

Pour **admin local** (après avoir défini `AUROUS_ADMIN_EMAIL` et `AUROUS_ADMIN_PASSWORD` dans `.env`, **sans les committer**) :

```text
php artisan db:seed --class=Database\Seeders\RolesSeeder
php artisan db:seed --class=Database\Seeders\PermissionsSeeder
php artisan db:seed --class=Database\Seeders\AdminUserSeeder
```

**Plus sûr pour l’admin (tous environnements) :**

```text
php artisan aurous:provision-admin
```

### 3.7 Commande « full dev » (à n’utiliser que sur base vide / dev dédiée)

Équivalent à `DatabaseSeeder`, **après** `migrate`, **sans** `fresh` :

```text
php artisan db:seed
```

**Conditions préalables sûres :**

1. `APP_ENV=local` (ou base Docker de dev vide, comme après `migrate` seul).
2. Comprendre que tout le **jeu de données démo AUROUS** sera chargé.
3. Pour un admin : définir `AUROUS_ADMIN_*` dans `.env` **ou** provisionner ensuite avec `aurous:provision-admin`.
4. **Ne pas** utiliser sur une base production contenant des données réelles.

---

## 4. Anomalies / points d’attention

1. **`CmsSeeder`** : email auteur codé `admin@aurous.com` ≠ `admin@aurous.test` (tests) ≠ email admin via `.env` → articles sans auteur possible.
2. **`CatalogSeeder`** : chemins `products/*.jpg` — le seed ne téléverse pas les fichiers ; le front peut afficher des images cassées sans assets storage.
3. **`PromotionSeeder`** : dates relatives à `now()` — comportement différent si seed relancé avant expiration.
4. **Base MySQL Docker actuelle** : après `migrate` seul, **aucune** donnée catalogue — le storefront API renverra un catalogue vide tant qu’aucun seed n’est approuvé.

---

## 5. Synthèse

| Question | Réponse courte |
|----------|----------------|
| Admin créé par seed ? | Oui, **si** variables d’environnement ; sinon non |
| Mots de passe en dur ? | Non pour admin ; fallback test **testing** seulement |
| Idempotent ? | Globalement oui (upsert) ; dates promos/CMS et mot de passe admin **non neutres** au re-seed |
| Démo / test ? | Oui — catalogue, CMS, coupons, shipping de démonstration |
| Production | **Ne pas** lancer le seed complet sans revue |
| Storefront | `Roles` + `Country` + `Warehouse` + `Category` + `Catalog` + `Shipping` (minimum) |

---

*Audit statique — aucun seeder exécuté — 2026-11-27*