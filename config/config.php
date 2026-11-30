<?php

// Predvolené nastavenia. Skutočné hodnoty (heslá, kľúče) patria do config/config.local.php,
// ktorý sa nenahráva do repozitára – vzor je v config/config.local.example.php.

return [
    'app' => [
        'name' => 'Diktáty',
        'url' => 'http://localhost:8080',   // verejná adresa bez lomky na konci
        'debug' => false,
        // Dlhý náhodný reťazec; podpisujú sa ním cookies a prihlasovacie kódy.
        'secret' => '',
        'timezone' => 'Europe/Bratislava',
        // E-maily, ktoré po prihlásení dostanú prístup do administrácie.
        'admin_emails' => [],
        // Kam chodia hlásenia chýb a kam môžu písať zákazníci.
        'support_email' => 'podpora@example.com',
        'terms_version' => '2026-12-01',
    ],

    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'diktaty',
        'user' => 'diktaty',
        'password' => '',
    ],

    'mail' => [
        'driver' => 'smtp',                 // 'smtp' alebo 'log' (zapisuje do storage/logs/mail.log)
        'host' => '',
        'port' => 587,
        'encryption' => 'tls',              // 'tls', 'ssl' alebo ''
        'user' => '',
        'password' => '',
        'from_email' => 'diktaty@example.com',
        'from_name' => 'Diktáty',
    ],

    'anthropic' => [
        'driver' => 'api',                  // 'api' alebo 'fake' (vývoj bez kľúča)
        'api_key' => '',
        'model' => 'claude-opus-5-5',
    ],

    'elevenlabs' => [
        'driver' => 'api',                  // 'api' alebo 'fake' (vývoj bez kľúča)
        'api_key' => '',
        'default_model' => 'eleven_multilingual_v2',
        'output_format' => 'mp3_44100_64',
    ],

    'stripe' => [
        'secret_key' => '',
        'webhook_secret' => '',
    ],

    'limits' => [
        'devices' => 3,                     // súčasne prihlásené zariadenia na účet
        'device_idle_days' => 90,           // nepoužívané zariadenie sa odhlási samo
        'login_code_minutes' => 15,
        'children' => 6,
        'welcome_credits' => 1,             // diktáty na mieru zadarmo po registrácii
        'generate_words_max' => 150,
        'own_text_chars_max' => 2000,
    ],

    // Balíčky. Ceny sú s DPH a slúžia na zobrazenie; účtuje sa podľa cien (Price) v Stripe.
    'plans' => [
        'free' => [
            'name' => 'Na skúšku',
            'catalog_per_month' => 3,       // null = neobmedzene
            'generated_per_month' => 0,
            'price_month' => 0.0,
            'price_year' => 0.0,
        ],
        'katalog' => [
            'name' => 'Katalóg',
            'catalog_per_month' => null,
            'generated_per_month' => 0,
            'price_month' => 2.99,
            'price_year' => 29.90,
            'stripe_price_month' => '',
            'stripe_price_year' => '',
        ],
        'standard' => [
            'name' => 'Katalóg + 5 na mieru',
            'catalog_per_month' => null,
            'generated_per_month' => 5,
            'price_month' => 4.99,
            'price_year' => 49.90,
            'stripe_price_month' => '',
            'stripe_price_year' => '',
            'featured' => true,
        ],
        'plus' => [
            'name' => 'Katalóg + 20 na mieru',
            'catalog_per_month' => null,
            'generated_per_month' => 20,
            'price_month' => 8.99,
            'price_year' => 89.90,
            'stripe_price_month' => '',
            'stripe_price_year' => '',
        ],
    ],

    // Jednorazové dokúpenie diktátov na mieru.
    'packs' => [
        'pack10' => [
            'name' => '10 diktátov na mieru',
            'credits' => 10,
            'price' => 3.49,
            'stripe_price' => '',
        ],
    ],

    // Jednotkové ceny služieb na odhad a evidenciu nákladov (USD).
    'costs' => [
        'claude_input_per_mtok' => 4.00,
        'claude_output_per_mtok' => 20.00,
        'tts_per_1k_chars' => ['default' => 0.08, 'eleven_flash_v2_5' => 0.04, 'eleven_turbo_v2_5' => 0.04],
        'usd_to_eur' => 0.95,
        // Na výpočet marže balíčkov: DPH a poplatky Stripe (karta EHP 1,5 % + 0,25 €, Billing 0,7 %).
        'vat_rate' => 0.23,
        'stripe_percent' => 0.022,
        'stripe_fixed' => 0.25,
        // Odhad pre kalkulačku v administrácii, kým nie sú skutočné merania.
        'est_input_tokens' => 1500,
        'est_output_tokens_base' => 1800,
        'est_output_tokens_per_word' => 22,
        'est_chars_per_word' => 6.4,
    ],

    // Údaje prevádzkovateľa pre pätu stránky a právne texty.
    // Sídlo a IČO sú z verejného registra (FinStat) – pred spustením ich over v obchodnom registri a doplň zvyšok.
    'company' => [
        'name' => 'Lab.cafe s.r.o.',
        'address' => 'Dvořákovo nábrežie 7529/4A, 811 01 Bratislava',
        'ico' => '50154273',
        'dic' => '',
        'ic_dph' => '',
        'register' => '',
        'email' => '',
        'phone' => '',
    ],
];
