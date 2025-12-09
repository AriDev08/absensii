<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    // untuk dev: pakai '*' agar gampang. Untuk lebih aman, masukkan origin Flutter webmu,
    // mis. 'http://localhost:xxxxx' atau 'http://127.0.0.1:xxxxx'
    'allowed_origins' => ['*'],

    // jika ingin pakai pola:
    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    // expose header jika perlu
    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];

