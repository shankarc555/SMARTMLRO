<?php

return [
    // Disabled by default because case and KYC information may be sensitive.
    // Add a provider adapter only after provider, retention and data-transfer terms are approved.
    'provider' => env('AI_COPILOT_PROVIDER', 'disabled'),
    'external_data_approved' => (bool) env('AI_COPILOT_EXTERNAL_DATA_APPROVED', false),
    // Add only adapters reviewed for retention, transfer terms, and supported scope.
    'adapters' => [
        'disabled' => App\Services\Copilot\DisabledInvestigationCopilot::class,
    ],
];
