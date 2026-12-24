<?php

return [
    'stripe' => [
        'enabled' => filter_var(env('STRIPE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'mercadopago' => [
        'enabled' => filter_var(env('MERCADOPAGO_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'public_key' => env('MERCADOPAGO_PUBLIC_KEY'),
        'access_token' => env('MERCADOPAGO_ACCESS_TOKEN'),
        'webhook_secret' => env('MERCADOPAGO_WEBHOOK_SECRET'),
    ],

    'invoicing' => [
        'driver' => env('INVOICING_DRIVER', 'manual'),
        'admin_email' => env('INVOICING_ADMIN_EMAIL', env('MAIL_FROM_ADDRESS', 'admin@easytax.mx')),
    ],
];
