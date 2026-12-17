<?php

declare(strict_types=1);

/**
 * Fenêtre opérationnelle de demande de retour (jours calendaires depuis delivered_at).
 * Ne remplace pas les textes légaux / garanties commerciales — voir P0-C.
 */
return [
    'window_days' => (int) env('RETURNS_WINDOW_DAYS', 7),
];