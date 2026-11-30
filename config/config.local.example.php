<?php

// Skopíruj ako config/config.local.php a doplň. Uvádzaj len to, čo sa líši od config/config.php.

return [
    'app' => [
        'url' => 'https://diktaty.example.sk',
        'secret' => 'SEM-DLHY-NAHODNY-RETAZEC-ASPON-40-ZNAKOV',
        'admin_emails' => ['ty@example.sk'],
        'support_email' => 'podpora@example.sk',
    ],

    'db' => [
        'host' => 'localhost',
        'name' => 'diktaty',
        'user' => 'diktaty',
        'password' => '',
    ],

    'mail' => [
        'host' => 'smtp.example.sk',
        'port' => 587,
        'user' => 'diktaty@example.sk',
        'password' => '',
        'from_email' => 'diktaty@example.sk',
    ],

    'anthropic' => ['api_key' => 'sk-ant-...'],
    'elevenlabs' => ['api_key' => 'sk_...'],

    'stripe' => [
        'secret_key' => 'sk_live_...',
        'webhook_secret' => 'whsec_...',
    ],

    // ID cien vytvorených v Stripe (Products → Prices).
    'plans' => [
        'katalog' => ['stripe_price_month' => 'price_...', 'stripe_price_year' => 'price_...'],
        'standard' => ['stripe_price_month' => 'price_...', 'stripe_price_year' => 'price_...'],
        'plus' => ['stripe_price_month' => 'price_...', 'stripe_price_year' => 'price_...'],
    ],
    'packs' => [
        'pack10' => ['stripe_price' => 'price_...'],
    ],

    'company' => [
        'name' => 'Lab.cafe s.r.o.',
        'address' => 'ulica a číslo, PSČ mesto',
        'ico' => '',
        'dic' => '',
        'ic_dph' => '',
        'register' => 'Obchodný register Mestského súdu Bratislava III, oddiel Sro, vložka č. …',
        'email' => 'podpora@example.sk',
        'phone' => '',
    ],
];
