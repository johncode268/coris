<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pilote de hachage
    |--------------------------------------------------------------------------
    | L'application historique utilise Argon2id. Le pilote reste configurable
    | pour les environnements de test, mais Argon2id est la valeur par défaut.
    */
    'driver' => env('HASH_DRIVER', 'argon2id'),

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
    ],

    'argon' => [
        'memory' => (int) env('ARGON_MEMORY', 65536),
        'threads' => (int) env('ARGON_THREADS', 1),
        'time' => (int) env('ARGON_TIME', 3),
        'verify' => (bool) env('ARGON_VERIFY', true),
    ],

    'rehash_on_login' => true,
];
