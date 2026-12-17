# AUROUS — Checklist lancement vitrine (scénario A)

Légende : **Vérifié** (preuve automatisée ou code) · **Action propriétaire** · **Non vérifié**

## Configuration déploiement

| Point | Statut |
|-------|--------|
| `VITE_USE_MOCKS=false` au build front | **Vérifié** — `frontend/.env.production` |
| `VITE_API_URL` = origine API publique (ex. `https://api.example.com/api/v1`) | **Action propriétaire** |
| HTTPS site + API | **Action propriétaire** |
| `APP_ENV=production`, `APP_DEBUG=false` backend | **Action propriétaire** |
| `PAYMENTS_ONLINE_CHECKOUT_ENABLED=false` (défaut) tant que PSP non validé | **Vérifié** — défaut config ; **Action propriétaire** en prod |
| Connexion base MySQL staging/prod | **Action propriétaire** |
| Migrations staging (preflight H2 puis `migrate`) | **Action propriétaire** — voir `STAGING_MIGRATION_RUNBOOK.md` |
| Stockage fichiers / images produits | **Action propriétaire** |
| SMTP si e-mails transactionnels attendus | **Non vérifié** |
| Sauvegarde + procédure restauration | **Action propriétaire** |

## Parcours client

| Point | Statut |
|-------|--------|
| Catalogue / fiche produit API réelle | **Vérifié** (mode API + tests catalogue) |
| Recherche overlay API | **Vérifié** (`SearchBar.tsx`) |
| Inscription / connexion | **Vérifié** (tests Auth) |
| Adresses compte | **Vérifié** (tests Address) |
| Panier | **Vérifié** (tests Cart) |
| Checkout API (`CheckoutAuthenticated`) | **Vérifié** — pas d’étape paiement fictive |
| Commande créée **impayée** (`payment_status: unpaid`, statut `pending`) | **Vérifié** (resolver + tests commande) |
| Confirmation client texte « paiement en attente » | **Vérifié** (`OrderSuccess` + i18n) |
| Pas de succès paiement trompeur | **Vérifié** (pas d’appel `/pay` côté front) |
| Idempotence commande (double clic) | **Vérifié** (header `Idempotency-Key` + `submittedOnce`) |
| Méthodes paiement API vides si checkout en ligne désactivé | **Vérifié** (`OnlinePaymentLaunchGateTest`) |
| Initiation paiement API refusée (503) si désactivé | **Vérifié** |

## Admin & sécurité

| Point | Statut |
|-------|--------|
| Connexion admin + RBAC | **Vérifié** (tests admin) |
| Commandes admin (payées / impayées) | **Vérifié** (`payment_status` sur ressources) |
| Admin produits/clients sans faux données (mode API) | **Vérifié** (EmptyState) |
| Secrets PSP absents du bundle front | **Vérifié** (inspection build — pas de clés) |
| Webhook refund H6 : événement **ignoré** sans ledger (pas réconciliation complète) | **Vérifié** (test dédié) |

## Rollback rapide

1. Revenir au build front précédent (artefact `dist` / hébergeur).
2. Si commandes impayées posent problème : désactiver bouton commande (déployer flag maintenance front) **ou** `APP_MAINTENANCE=true` backend.
3. Ne pas exécuter `migrate:rollback` en prod sans sauvegarde ; restaurer dump MySQL si besoin.

## Soumission commande sans paiement en ligne

**Oui, sûr pour le scénario A** si :

- `PAYMENTS_ONLINE_CHECKOUT_ENABLED=false` en production ;
- le client lit la confirmation « paiement en attente » ;
- l’équipe traite manuellement le suivi / annulation des commandes impayées selon process interne.