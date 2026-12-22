<?php

declare(strict_types=1);

return [
    'paths' => ['api/*', 'broadcasting/auth'],

    'allowed_methods' => ['*'],

    // Only the listed frontends may send the auth cookie (credentials need exact origins, never *).
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'FRONTEND_URLS',
        'http://localhost:3000,http://localhost:5173,http://127.0.0.1:3000,http://127.0.0.1:5173',
    ))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Content-Language', 'Retry-After'],

    'max_age' => 600,

    'supports_credentials' => true,
];
