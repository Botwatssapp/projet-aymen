# AUROUS — Rapport Phase 2.2 : Gestion des adresses client

**Date :** 27 novembre 2025

---

## 1. Constat initial

**Déjà en place (Phase 2)**  
- API `GET/POST/PATCH/DELETE /api/v1/account/addresses` (Sanctum).  
- `AddressController` avec `ensureSingleDefault`, `StoreAddressRequest`, `AddressResource`.  
- Front : `api/addresses.ts`, requêtes TanStack via `useAddresses`, page `/compte/adresses` **partielle** (formulaire non lié, pas d’édition, suppression sans confirmation).

**Manques identifiés**  
- Pas d’endpoint adresse par défaut dédié ni promotion automatique après suppression du défaut.  
- UI non connectée aux champs réels ; pas de gestion 422 côté formulaire.  
- Type `Address` insuffisant pour le checkout futur (`countryCode`, `firstName`, etc.).  
- Tests backend adresses absents ; autorisation explicite sur update/destroy insuffisante pour les tests IDOR.

---

## 2. Fonctionnalités livrées

### Backend
| Opération | Endpoint |
|-----------|----------|
| Liste | `GET /account/addresses` |
| Création | `POST /account/addresses` |
| Mise à jour | `PATCH /account/addresses/{uuid}` |
| Suppression | `DELETE /account/addresses/{uuid}` |
| Définir par défaut | `PATCH /account/addresses/{uuid}/default` |
| Lire le défaut | `GET /account/addresses/default` (404 si aucune) |

**Intégrité**  
- Transactions sur création / mise à jour / suppression.  
- Une seule adresse `is_default` par utilisateur (`ensureSingleDefault`).  
- Première adresse → défaut automatique si non précisé.  
- Suppression du défaut → une autre adresse devient défaut (la plus récente).  
- **IDOR** : résolution via `$request->user()->addresses()` ; contrôle 403 explicite sur update, destroy, makeDefault ; `StoreAddressRequest::authorize()` sur les PATCH.

### Frontend
- Formulaire validé (`react-hook-form`) : `AddressForm`.  
- CRUD complet + confirmation de suppression (modal).  
- Définir par défaut (action carte).  
- États chargement, erreur (`ErrorState` + retry), vide enrichi.  
- Erreurs API / validation 422 affichées.  
- Hooks : `useAddresses`, `useDefaultAddress`, mutations create/update/delete/setDefault.  
- Helpers checkout : `fetchDefaultAddress`, `selectDefaultAddress`, type `Address` enrichi.  
- i18n FR / EN / AR pour les libellés adresses.

---

## 3. Contrat API (payload)

Champs acceptés (alignés `StoreAddressRequest`) :

| Champ | Règles |
|-------|--------|
| `first_name`, `last_name` | Requis (create), string |
| `line1`, `city` | Requis (create) |
| `country_code` | Requis, ISO-2 |
| `line2`, `region`, `postal_code`, `phone`, `label`, `company` | Optionnels |
| `type` | `shipping` \| `billing` \| `both` |
| `is_default` | booléen |

Réponse : enveloppe `{ success, data, message }` avec `AddressResource` (`id` = uuid).

---

## 4. Fichiers modifiés / ajoutés

**Backend**  
- `app/Domains/Users/Http/Controllers/AddressController.php`  
- `app/Domains/Users/Http/Requests/StoreAddressRequest.php`  
- `app/Domains/Users/Routes/api.php`  
- `tests/Feature/AddressApiTest.php` (nouveau)

**Frontend**  
- `src/types/index.ts` (`Address` enrichi)  
- `src/api/addresses.ts`  
- `src/lib/addressForm.ts` (nouveau)  
- `src/components/account/AddressForm.tsx` (nouveau)  
- `src/hooks/useAddresses.ts`  
- `src/hooks/useOrders.ts` (réexport)  
- `src/pages/account/Addresses.tsx`  
- `src/data/account.ts`  
- `src/api/orders.ts` (mock order address fields)  
- `src/i18n/locales/{fr,en,ar}.json`

---

## 5. Sécurité

- Toutes les routes sous `auth:sanctum` + préfixe `account`.  
- Aucun `user_id` accepté du client.  
- Accès inter-comptes → **403** (vérifié en test).  
- Validation serveur ; erreurs **422** avec `errors`.  
- Pas de `migrate:fresh` ; aucune migration nouvelle.

---

## 6. Tests exécutés

| Commande | Résultat |
|----------|----------|
| `php artisan test` | **38 passed** (incl. 9 × `AddressApiTest`) |
| `npm run build` | **Succès** |
| `npm run lint` | **Succès** — mêmes avertissements oxlint qu’avant Phase 2.2 (aucun nouveau bloquant) |

**Non exécuté** : tests unitaires frontend (aucun framework configuré).

---

## 7. Limitations restantes

- Pas de sélecteur pays dynamique depuis `GET /countries` (liste fixe MA/FR/BE/CH/CA/US).  
- Pas de champ `company` dans le formulaire UI (supporté par l’API).  
- Checkout non implémenté ; `useDefaultAddress` prêt mais non consommé en flux commande.  
- Mocks : création mock ne persiste pas en liste locale (comportement Phase 2 inchangé).

---

## 8. Vérification manuelle

1. `VITE_USE_MOCKS=false`, utilisateur connecté.  
2. `/compte/adresses` : créer une adresse complète, vérifier badge « Par défaut ».  
3. En ajouter une seconde, « Définir comme adresse par défaut » sur la carte.  
4. Modifier la première via « Modifier ».  
5. Supprimer avec confirmation ; vérifier que le défaut reste cohérent.  
6. DevTools → requêtes vers `/api/v1/account/addresses*` avec Bearer Sanctum.

---

## Définition de done (Phase 2.2)

- ✅ CRUD adresses réel + défaut + récupération du défaut.  
- ✅ UI compte complète, responsive, feedback erreurs/succès.  
- ✅ Types et hooks réutilisables pour le checkout futur.  
- ✅ Tests backend + build/lint verts.  
- ✅ Aucune régression volontaire sur phases 1 / 2 / 2.1.