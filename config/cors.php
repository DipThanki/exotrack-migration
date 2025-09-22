<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'api/V1/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['https://exo-frontend.web.app', 'http://localhost:5173','https://exo-frontend.web.app/api/V1/*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Authorization'],

    'max_age' => 0,

    'supports_credentials' => true,
];
