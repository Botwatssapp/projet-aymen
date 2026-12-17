<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Paramètres métier AUROUS
    |--------------------------------------------------------------------------
    */

    'currency' => env('AUROUS_CURRENCY', 'MAD'),

    'order_number_prefix' => env('AUROUS_ORDER_PREFIX', 'AUR'),

    // Durée de vie d'un panier invité avant purge (en jours).
    'guest_cart_ttl_days' => (int) env('AUROUS_GUEST_CART_TTL', 14),

    'free_shipping_above' => env('AUROUS_FREE_SHIPPING_ABOVE', 600),

    'reviews' => [
        // Les avis sont modérés avant publication.
        'auto_approve' => (bool) env('AUROUS_REVIEWS_AUTO_APPROVE', false),
    ],

    'analytics' => [
        'allowed_events' => [
            'page_view',
            'product_view',
            'add_to_cart',
            'remove_from_cart',
            'begin_checkout',
            'purchase',
            'search',
            'newsletter_signup',
            'contact_submit',
        ],
        'max_properties' => 20,
        'max_property_length' => 500,
    ],

];
