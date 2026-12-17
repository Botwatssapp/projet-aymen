# AUROUS — Plan de seed minimal storefront

**Environnement visé :** Laravel sur Windows, MySQL Docker **8.4.13**, base `aurous` (66 tables migrées, **non seedée**).  
**Statut :** planification uniquement — **aucune commande `db:seed` ni SQL destructif n’a été exécutée** pour rédiger ce document.

Référence : `SEEDERS_AUDIT_REPORT.md`.

---

## 1. Objectif

Charger le minimum pour :

- parcourir le catalogue (API produits / catégories),
- s’inscrire en tant que client,
- constituer un panier, obtenir un **devis livraison** et passer commande (avec `shipping_method` seedé).

Hors périmètre : admin, permissions, CMS, coupons, moyens de paiement.

---

## 2. Classes de seeders et ordre exact

| Étape | Classe (`--class=`) | Fichier |
|-------|---------------------|---------|
| 1 | `Database\Seeders\RolesSeeder` | `backend/database/seeders/RolesSeeder.php` |
| 2 | `Database\Seeders\CountrySeeder` | `backend/database/seeders/CountrySeeder.php` |
| 3 | `Database\Seeders\WarehouseSeeder` | `backend/database/seeders/WarehouseSeeder.php` |
| 4 | `Database\Seeders\CategorySeeder` | `backend/database/seeders/CategorySeeder.php` |
| 5 | `Database\Seeders\CatalogSeeder` | `backend/database/seeders/CatalogSeeder.php` |
| 6 | `Database\Seeders\ShippingSeeder` | `backend/database/seeders/ShippingSeeder.php` |

**Interdit pour ce plan :** `php artisan db:seed` (sans `--class`), `DatabaseSeeder`, `migrate:fresh`, `db:wipe`.

---

## 3. Dépendances et clés étrangères

### 3.1 Graphe logique

```text
RolesSeeder          (indépendant)
CountrySeeder        (indépendant)
WarehouseSeeder      (indépendant)
CategorySeeder       (parent_id auto dans le même seeder)
       │
       ├── requis par CatalogSeeder (slugs catégories dans products)
       │
WarehouseSeeder ─────┘
       │
CatalogSeeder ───────► inventaires + warehouse_stocks (si entrepôt is_default)
ShippingSeeder       (indépendant FK ; après catalogue pour QA manuelle)
RolesSeeder ─────────► AuthService.register / login (rôle customer)
CountrySeeder ───────► API pays / villes (adresses client)
```

### 3.2 Détail par seeder

| Seeder | Dépend de | FK / risque si ordre inversé |
|--------|-----------|------------------------------|
| **RolesSeeder** | — | — |
| **CountrySeeder** | — | — |
| **WarehouseSeeder** | — | Sans entrepôt défaut : `CatalogSeeder` crée quand même produits/inventaires, mais **pas** de lignes `warehouse_stocks` |
| **CategorySeeder** | — | Parents créés avant enfants (dans le script) |
| **CatalogSeeder** | Catégories (slugs), entrepôt défaut recommandé | Catégories manquantes → pivot `product_categories` vide (produits orphelins de navigation) ; pas d’erreur FK bloquante |
| **ShippingSeeder** | — | Aucune FK vers produits |

### 3.3 Dépendances **non** requises (vérification code)

| Besoin | Seeders concernés | Verdict |
|--------|-------------------|---------|
| **Admin / utilisateur** | `CatalogSeeder` | Aucune référence `User` |
| **CMS** | `CatalogSeeder`, `CategorySeeder`, `ShippingSeeder` | Aucune |
| **Coupons / promotions** | Catalogue, shipping, commande | Checkout **sans** coupon possible ; `PromotionSeeder` **non** requis |
| **Moyens de paiement** | Commande | `POST /orders` crée commande **unpaid** ; `PaymentMethodSeeder` **non** requis pour storefront catalog + commande |
| **Permissions** | Front public | **Non** requis (rôle `customer` suffit via `RolesSeeder`) |

### 3.4 `CmsSeeder` — auteur `admin@aurous.com`

Incohérence documentée (email en dur ≠ admin `.env`).  
**Aucune modification de code** dans ce plan : `CmsSeeder` n’est pas exécuté. Correctif à prévoir seulement si vous seed le CMS plus tard.

---

## 4. Enregistrements attendus (première exécution sur base vide)

| Seeder | Quantité | Contenu |
|--------|----------|---------|
| RolesSeeder | 3 | `admin`, `manager`, `customer` |
| CountrySeeder | 8 + 8 | Pays + villes marocaines |
| WarehouseSeeder | 2 | `AGA-01` (défaut), `CAS-01` |
| CategorySeeder | 12 | 6 racines + 6 enfants |
| CatalogSeeder | 1 marque + 4 attributs + valeurs | Marque AUROUS ; contenance, type peau, etc. |
| CatalogSeeder (produits) | **14 fiches produit** | Voir tableau §5 |
| CatalogSeeder (stock) | 1 `inventories` / variante ; `warehouse_stocks` si entrepôt défaut | Stocks numériques démo |
| ShippingSeeder | 3 zones, 6 méthodes | Dont `ma-standard`, `pickup-agadir` pour `MA` |

---

## 5. Produits `CatalogSeeder` (inspection statique)

`CatalogSeeder::products()` retourne **14 entrées** produit (une par `slug` racine).  
*(L’audit global mentionnait parfois 15 : le dénombrement actuel du tableau source en donne **14**.)*

| # | Slug |
|---|------|
| 1 | `huile-argan-bio-pure` |
| 2 | `huile-argan-desodorisee` |
| 3 | `huile-figue-de-barbarie` |
| 4 | `creme-hydratante-jour-argan` |
| 5 | `creme-riche-nuit-argan-figue` |
| 6 | `serum-visage-argan-vitamine-e` |
| 7 | `savon-noir-beldi-eucalyptus` |
| 8 | `savon-alep-surgras-argan` |
| 9 | `ghassoul-rhassoul-argile` |
| 10 | `gommage-corps-argan-abricot` |
| 11 | `baume-levres-argan-miel` |
| 12 | `shampoing-solide-argan-ghassoul` |
| 13 | `coffret-decouverte-aurous` |
| 14 | `coffret-prestige-rituel-argan` |

Variantes SKU, traduction EN (certains produits), chemins `products/*.jpg` (fichiers **non** uploadés par le seed).

---

## 6. Idempotence (relance sans `fresh`)

| Seeder | Mécanisme | Sûr de relancer ? | Effets de réécriture |
|--------|-----------|-------------------|----------------------|
| RolesSeeder | `updateOrCreate` sur `slug` | **Oui** | Met à jour libellés/descriptions |
| CountrySeeder | `updateOrCreate` | **Oui** | Met à jour noms |
| WarehouseSeeder | `updateOrCreate` sur `code` | **Oui** | |
| CategorySeeder | `updateOrCreate` sur `slug` | **Oui** | Réapplique parent/SEO/position |
| CatalogSeeder | `updateOrCreate` + `sync` pivots | **Oui** (pas de doublons SKU/slug) | **`published_at` recalculé** (`now()->subDays(...)`), **stocks réinitialisés** aux valeurs seed, pivots catégories **resynchronisés** |
| ShippingSeeder | `updateOrCreate` | **Oui** | Coûts / libellés écrasés par données seed |

**Base déjà vide :** première exécution = insertions uniquement (pas d’écrasement de données métier réelles).  
**Base contenant déjà vos propres produits** : risque d’**écrasement** pour les slugs/SKU collisionnant avec la démo AUROUS.

---

## 7. Configuration d’environnement requise

Avant d’exécuter le plan (quand vous l’approuverez) :

| Variable / condition | Valeur attendue |
|----------------------|-----------------|
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `127.0.0.1` |
| `DB_DATABASE` | `aurous` |
| Utilisateur MySQL | `aurous` (Docker), mot de passe dans `.env` local |
| Migrations | Déjà appliquées (`migrate:status` = Ran) |
| `AUROUS_ADMIN_*` | **Ne pas définir** pour ce plan (pas de seed admin) |
| `APP_ENV` | `local` recommandé |

Après modification `.env` : `php artisan config:clear`.

**Non requis :** `VITE_*`, coupons, clés paiement.

---

## 8. Commandes PowerShell (à exécuter manuellement, une fois le plan approuvé)

Depuis la racine du projet ; **ne pas coller en production** sans revue.

```powershell
Set-Location "c:\Users\hp\OneDrive\Desktop\Projet Aymen\backend"

# Prérequis
php artisan config:clear

# Vérification connexion (optionnel, sans écrire de données)
php artisan tinker --execute="echo DB::connection()->getDatabaseName();"

# Seed minimal storefront — un seeder à la fois, dans l’ordre
php artisan db:seed --class="Database\Seeders\RolesSeeder"
php artisan db:seed --class="Database\Seeders\CountrySeeder"
php artisan db:seed --class="Database\Seeders\WarehouseSeeder"
php artisan db:seed --class="Database\Seeders\CategorySeeder"
php artisan db:seed --class="Database\Seeders\CatalogSeeder"
php artisan db:seed --class="Database\Seeders\ShippingSeeder"

# Contrôles post-seed (lecture seule)
php artisan tinker --execute="echo App\Domains\Catalog\Models\Product::count();"
php artisan tinker --execute="echo App\Domains\Shipping\Models\ShippingMethod::count();"
```

### 8.1 Vérifications SQL suggérées (lecture seule)

```sql
SELECT COUNT(*) FROM products WHERE is_published = 1;
SELECT COUNT(*) FROM categories;
SELECT code FROM shipping_methods WHERE shipping_zone_id IN (SELECT id FROM shipping_zones WHERE code = 'MA');
```

Attendu indicatif : **14** produits publiés, **12** catégories, méthodes `pickup-agadir`, `ma-standard`, `ma-express`.

---

## 9. Risques et garde-fous

| Risque | Mitigation |
|--------|------------|
| Exécution accidentelle sur prod | `APP_ENV=production` + revue ; n’utiliser que les `--class` ci-dessus |
| Données démo écrasant un catalogue réel | Ne lancer que sur base **vide** ou dédiée dev Docker |
| Images PDP cassées | Seed ne dépose pas les JPEG ; ajouter assets `storage` / médias séparément |
| Inscription client sans rôle | Vérifier étape 1 `RolesSeeder` exécutée |
| Commande sans livraison | Vérifier étape 6 ; `shipping_method` = `ma-standard` par défaut côté API |
| Admin absent | Volontaire ; utiliser plus tard `php artisan aurous:provision-admin` (hors plan) |
| Coupons invalides au checkout | Normal sans `PromotionSeeder` ; codes inexistants → 422 |

---

## 10. Synthèse opérateur

1. Confirmer MySQL **8.4.13** et base `aurous` migrée vide.
2. `config:clear`.
3. Exécuter les **6** seeders dans l’ordre (§8).
4. Contrôler **14** produits et méthodes livraison `MA`.
5. **Ne pas** lancer `DatabaseSeeder` ni seeders admin/CMS/promo.
6. Démarrer backend + front `VITE_USE_MOCKS=false` pour test storefront.

---

*Plan préparé — aucun seed exécuté — 2026-11-27*