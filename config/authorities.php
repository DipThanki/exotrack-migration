<?php

return [
    /*
    |--------------------------------------------------------------------------
    | External Authority API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for external integrations with financial authorities
    | DGA, DGRAD, and DGDA systems
    |
    */

    'authorities' => [
        'DGI' => [
            'name' => 'Direction Générale des Impôts',
            'api_base_url' => env('DGI_API_URL'),
            'api_key' => env('DGI_API_KEY'),
            'webhook_url' => env('DGI_WEBHOOK_URL'),
            'timeout' => 30,
            'custom_duties' => ['TVA', 'TVA à l\'importation'],
            'endpoints' => [
                'submit_request' => '/api/v1/tax-exemption/submit',
                'check_status' => '/api/v1/tax-exemption/status/{request_id}',
                'get_approval' => '/api/v1/tax-exemption/approval/{request_id}',
            ],
        ],
        
        'DGDA' => [
            'name' => 'Direction Générale des Douanes Algériennes',
            'api_base_url' => env('DGDA_API_URL'),
            'api_key' => env('DGDA_API_KEY'),
            'webhook_url' => env('DGDA_WEBHOOK_URL'),
            'timeout' => 30,
            'custom_duties' => ['Droits de douane'],
            'endpoints' => [
                'submit_request' => '/api/v1/customs-exemption/submit',
                'check_status' => '/api/v1/customs-exemption/status/{request_id}',
                'get_approval' => '/api/v1/customs-exemption/approval/{request_id}',
            ],
        ],
        
        'DGRAD' => [
            'name' => 'Direction Générale de la Réglementation et des Affaires Douanières',
            'api_base_url' => env('DGRAD_API_URL'),
            'api_key' => env('DGRAD_API_KEY'),
            'webhook_url' => env('DGRAD_WEBHOOK_URL'),
            'timeout' => 30,
            'custom_duties' => ['Taxes DGRAD à l\'importation'],
            'endpoints' => [
                'submit_request' => '/api/v1/admin-revenue/submit',
                'check_status' => '/api/v1/admin-revenue/status/{request_id}',
                'get_approval' => '/api/v1/admin-revenue/approval/{request_id}',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Integration Settings
    |--------------------------------------------------------------------------
    */
    
    'integration' => [
        'enabled' => env('AUTHORITIES_INTEGRATION_ENABLED', false),
        'retry_attempts' => 3,
        'retry_delay' => 5, // seconds
        'fallback_to_internal' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Security
    |--------------------------------------------------------------------------
    */
    
    'webhook' => [
        'secret' => env('AUTHORITIES_WEBHOOK_SECRET'),
        'verify_ssl' => env('AUTHORITIES_WEBHOOK_VERIFY_SSL', true),
    ],
];
