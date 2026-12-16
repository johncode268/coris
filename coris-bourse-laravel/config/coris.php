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
    ],

    'withdrawals' => [
        'minimum_xof' => 20_000,
        'deposits_threshold_xof' => 500_000,
        'waiting_days' => 230,
        'destination_country' => 'CM',
        'destination_currency' => 'XAF',
        // Frais déduits du montant demandé. `fee_bearer` vaut `beneficiary`
        // (le client les supporte) ou `platform` (aucun frais client).
        'fee_bps' => 0,
        'fee_bearer' => 'beneficiary',
    ],

    'deposits' => [
        'minimum_xof' => 10_000,
        'maximum_xof' => 5_000_000,
    ],

    'trading' => [
        'fee_bps' => 50,
        // Séance de marché. `enforce` reste faux tant que le calendrier
        // n'est pas contractualisé : aucune soumission n'est bloquée.
        'session' => [
            'enforce' => env('CORIS_ENFORCE_SESSION', false),
            'timezone' => env('CORIS_MARKET_TIMEZONE', 'Africa/Ouagadougou'),
            'days' => [1, 2, 3, 4, 5],
            'open' => '09:00',
            'close' => '15:30',
        ],
        'max_open_orders_per_user' => (int) env('CORIS_MAX_OPEN_ORDERS', 25),
        'minimum_order_xof' => (int) env('CORIS_MIN_ORDER_XOF', 0),
        'maximum_order_xof' => (int) env('CORIS_MAX_ORDER_XOF', 0),
    ],

    'activation' => [
        // Le caractère remboursable reste une décision métier : l'opération
        // n'est possible que si elle est explicitement activée.
        'refund_enabled' => env('ACTIVATION_REFUND_ENABLED', false),
    ],

    'test_users' => [
        'enabled' => env('CORIS_SEED_TEST_USERS', false),
        'accounts' => [
            'investor' => [
                'email' => env('CORIS_TEST_INVESTOR_EMAIL'),
                'password' => env('CORIS_TEST_INVESTOR_PASSWORD'),
            ],
            'back_office' => [
                'email' => env('CORIS_TEST_BACK_OFFICE_EMAIL'),
                'password' => env('CORIS_TEST_BACK_OFFICE_PASSWORD'),
            ],
            'admin' => [
                'email' => env('CORIS_TEST_ADMIN_EMAIL'),
                'password' => env('CORIS_TEST_ADMIN_PASSWORD'),
            ],
            'super_admin' => [
                'email' => env('CORIS_TEST_SUPER_ADMIN_EMAIL'),
                'password' => env('CORIS_TEST_SUPER_ADMIN_PASSWORD'),
            ],
        ],
    ],

    'kyc' => [
        'disk' => env('KYC_STORAGE_DISK', 'kyc'),
        'max_bytes' => 10 * 1024 * 1024,
        'allowed_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],
        'max_submissions_per_hour' => 3,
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

    /*
    |--------------------------------------------------------------------------
    | Transmission des ordres à un courtier / SGI
    |--------------------------------------------------------------------------
    | Adaptateur HTTP générique : aucune sémantique n'est présumée au-delà de la
    | référence retournée. Tant que `enabled` est faux ou que l'URL est vide,
    | les ordres restent `pending` et ne sont jamais présentés comme transmis.
    */
    'broker' => [
        'enabled' => env('BROKER_ENABLED', false),
        'base_url' => env('BROKER_BASE_URL'),
        'api_key' => env('BROKER_API_KEY'),
        'hmac_secret' => env('BROKER_HMAC_SECRET'),
        'timeout_seconds' => (int) env('BROKER_TIMEOUT_SECONDS', 15),
        'submit_path' => env('BROKER_SUBMIT_PATH', '/orders'),
        'status_path' => env('BROKER_STATUS_PATH', '/orders/{reference}'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Canaux de notification et supervision
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'sms' => env('CORIS_NOTIFY_SMS_PROVIDER', 'unset'),
        'whatsapp' => env('CORIS_NOTIFY_WHATSAPP_PROVIDER', 'unset'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fournisseur HTTP générique SMS / WhatsApp
    |--------------------------------------------------------------------------
    | Gabarit `{to}` / `{message}` ; si le gabarit est un objet JSON, il est
    | envoyé en JSON, sinon en corps brut. Aucun envoi sans URL HTTPS.
    */
    'messaging' => [
        'timeout_seconds' => (int) env('SMS_HTTP_TIMEOUT_SECONDS', 15),
        'success_codes' => [200, 201, 202, 204],
        'sms' => [
            'url' => env('SMS_HTTP_URL'),
            'method' => env('SMS_HTTP_METHOD', 'POST'),
            'token' => env('SMS_HTTP_TOKEN'),
            'headers' => [],
            'body' => env('SMS_HTTP_BODY', '{"to":"{to}","message":"{message}"}'),
        ],
        'whatsapp' => [
            'url' => env('WHATSAPP_HTTP_URL'),
            'method' => env('WHATSAPP_HTTP_METHOD', 'POST'),
            'token' => env('WHATSAPP_HTTP_TOKEN'),
            'headers' => [],
            'body' => env('WHATSAPP_HTTP_BODY', '{"to":"{to}","message":"{message}"}'),
        ],
    ],

    'alerts' => [
        'email' => env('CORIS_ALERT_EMAIL'),
        'notification_backlog_minutes' => (int) env('CORIS_ALERT_BACKLOG_MINUTES', 30),
        'stale_deposit_minutes' => (int) env('CORIS_ALERT_STALE_DEPOSIT_MINUTES', 60),
        'stale_withdrawal_hours' => (int) env('CORIS_ALERT_STALE_WITHDRAWAL_HOURS', 48),
        'storage_min_free_percent' => (int) env('CORIS_ALERT_STORAGE_MIN_PERCENT', 10),
    ],
];
