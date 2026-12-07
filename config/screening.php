<?php

return [
    /*
    | Select a registered provider adapter. The built-in adapter is limited to
    | fictional local fixtures and must never be used for real decisions.
    */
    'provider' => env('SCREENING_PROVIDER', 'synthetic_demo'),

    // Sending customer identity data to an external provider requires a separate,
    // explicit operator decision after vendor terms and scope are reviewed.
    'external_data_approved' => (bool) env('SCREENING_EXTERNAL_DATA_APPROVED', false),

    // Only adapters registered in application code may be selected by name.
    'adapters' => [
        'synthetic_demo' => App\Services\Screening\SyntheticScreeningProvider::class,
        'opensanctions' => App\Services\Screening\OpenSanctionsScreeningProvider::class,
    ],

    'opensanctions' => [
        'api_key' => env('OPEN_SANCTIONS_API_KEY', ''),
        'base_url' => rtrim((string) env('OPEN_SANCTIONS_BASE_URL', 'https://api.opensanctions.org'), '/'),
        'algorithm' => env('OPEN_SANCTIONS_MATCH_ALGORITHM', 'best'),
        'threshold' => (float) env('OPEN_SANCTIONS_MATCH_THRESHOLD', 0.7),
        'limit' => (int) env('OPEN_SANCTIONS_MATCH_LIMIT', 5),
        'connect_timeout' => 5,
        'timeout' => 20,
    ],
];
