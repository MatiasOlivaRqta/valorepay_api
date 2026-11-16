<?php

declare(strict_types=1);

return [
    'base_url' => env('BANK_SIMULATOR_URL'),
    'bank_a' => [
        'api_key' => env('BANK_A_API_KEY'),
    ],
    'bank_b' => [
        'api_key' => env('BANK_B_API_KEY'),
    ],
    'priority' => explode(',', env('BANK_PRIORITY', 'A,B')),
    'circuit_breaker' => [
        'failure_threshold' => 3,
        'open_seconds' => 30,
    ],
    'psp_code' => env('BANK_PSP_CODE'),
];
