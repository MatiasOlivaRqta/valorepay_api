<?php

declare(strict_types=1);

return [
    'base_url' => env('BANK_SIMULATOR_URL'),
    'bank_a' => [
        'api_key' => env('BANK_A_API_KEY'),
    ],
    'psp_code' => env('BANK_PSP_CODE'),
];
