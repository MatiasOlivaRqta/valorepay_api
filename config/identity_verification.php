<?php

declare(strict_types=1);

return [
    'didit' => [
        'base_url' => env('DIDIT_BASE_URL', 'https://verification.didit.me'),
        'api_key' => env('DIDIT_API_KEY'),
        'webhook_secret' => env('DIDIT_WEBHOOK_SECRET'),
        'kyc_workflow_id' => env('DIDIT_KYC_WORKFLOW_ID'),
        'kyb_workflow_id' => env('DIDIT_KYB_WORKFLOW_ID'),
    ],
];
