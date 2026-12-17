<?php

return [

    /*
    | Paiement en ligne client (initiation PSP). Désactivé par défaut pour lancement vitrine.
    | Activer uniquement après intégration PSP vérifiée en sandbox.
    */
    'online_checkout_enabled' => (bool) env('PAYMENTS_ONLINE_CHECKOUT_ENABLED', false),

    /*
    | Remboursements PSP « live » uniquement si activé explicitement (déc. 32, Phase 2).
    */
    'verified_live_refunds' => (bool) env('PAYMENTS_VERIFIED_LIVE_REFUNDS', false),

];