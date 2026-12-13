<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Domaine métier CORIS BOURSE
    |--------------------------------------------------------------------------
    | Les montants sont exprimés en XOF (entiers). Les seuils reprennent le
    | cahier des charges historique et sont volontairement centralisés ici.
    */
    'environment' => env('CORIS_ENV', env('APP_ENV', 'production')),

    'app_key' => env('CORIS_APP_KEY'),

    'countries' => ['BJ', 'BF', 'CI', 'GW', 'ML', 'NE', 'SN', 'TG'],

    'session' => [
        'investor_idle_minutes' => (int) env('CORIS_INVESTOR_IDLE_MINUTES', 60),
        'staff_idle_minutes' => (int) env('CORIS_STAFF_IDLE_MINUTES', 15),
        'mfa_lifetime_minutes' => (int) env('CORIS_MFA_LIFETIME_MINUTES', 15),
    ],

    'withdrawals' => [
        'minimum_xof' => 20_000,
        'deposits_threshold_xof' => 500_000,
        'waiting_days' => 230,
        'destination_country' => 'CM',
        'destination_currency' => 'XAF',
    ],

    'deposits' => [
        'minimum_xof' => 10_000,
        'maximum_xof' => 5_000_000,
    ],

    'trading' => [
        'fee_bps' => 50,
    ],

    'activation' => [
        'default_deposit_xof' => 100_000,
        'minimum_deposit_xof' => 10_000,
        'maximum_deposit_xof' => 10_000_000,
    ],

    'kyc' => [
        'disk' => env('KYC_STORAGE_DISK', 'kyc'),
        'max_bytes' => 10 * 1024 * 1024,
        'allowed_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'max_submissions_per_hour' => 3,
    ],

    'otp' => [
        'expires_minutes' => 15,
        'max_attempts' => 10,
        'resend_seconds' => 60,
        'code_length' => 6,
        'providers' => [
            'email' => env('CORIS_OTP_EMAIL_PROVIDER', 'log'),
            'sms' => env('CORIS_OTP_SMS_PROVIDER', 'unset'),
            'whatsapp' => env('CORIS_OTP_WHATSAPP_PROVIDER', 'unset'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Agrégateur de paiement Saspay (https://saspay.me)
    |--------------------------------------------------------------------------
    | Deux environnements et deux clés distinctes :
    |   - sandbox : https://sandbox-api.saspay.me/api/v1 (sk_test_...)
    |   - live    : https://api.saspay.me/api/v1         (sk_live_...)
    |
    | `enabled` et `xof_confirmed` restent à false par défaut : aucune collecte
    | réelle n'est possible avant validation du compte marchand et de la
    | devise XOF en sandbox.
    */
    'saspay' => [
        'enabled' => env('SASPAY_ENABLED', false),
        'xof_confirmed' => env('SASPAY_XOF_CONFIRMED', false),
        'base_url' => env('SASPAY_BASE_URL', 'https://sandbox-api.saspay.me/api/v1'),
        'secret_key' => env('SASPAY_SECRET_KEY'),
        'webhook_secret' => env('SASPAY_WEBHOOK_SECRET'),
        'return_url' => env('SASPAY_RETURN_URL'),
        'timeout_seconds' => (int) env('SASPAY_TIMEOUT_SECONDS', 15),
        'payout_enabled' => env('SASPAY_PAYOUT_ENABLED', false),
        'payout_fees_confirmed' => env('SASPAY_PAYOUT_FEES_CONFIRMED', false),
        // Libellé interne => code réseau Saspay (cf. docs /reference/formats).
        'payout_networks' => [
            'mtn_cameroun' => 'mtn_cm',
            'mtn_cm' => 'mtn_cm',
            'orange_cameroun' => 'orange_cm',
            'orange_cm' => 'orange_cm',
        ],
    ],

    'market' => [
        // Cours BRVM en direct depuis le site officiel (cours différés de 15 min).
        'live' => env('CORIS_MARKET_LIVE', true),
        'resume_url' => env('CORIS_MARKET_RESUME_URL', 'https://www.brvm.org/fr/resume'),
        'quotes_url' => env('CORIS_MARKET_QUOTES_URL', 'https://www.brvm.org/fr/cours-actions/0'),
        'cache_seconds' => (int) env('CORIS_MARKET_CACHE_SECONDS', 300),
        'timeout_seconds' => (int) env('CORIS_MARKET_TIMEOUT_SECONDS', 8),
        'user_agent' => env(
            'CORIS_MARKET_USER_AGENT',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Safari/537.36',
        ),
    ],

    'staff' => [
        'roles' => ['back_office', 'admin', 'super_admin'],
        'bootstrap_confirmation' => env('CORIS_BOOTSTRAP_SUPER_ADMIN_CONFIRM', ''),
    ],
];
