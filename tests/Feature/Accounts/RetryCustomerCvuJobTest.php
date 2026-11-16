<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Infrastructure\Queue\RetryCustomerCvuJob;

uses(RefreshDatabase::class);

const JOB_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';
const JOB_CUSTOMER_CUIT = '30500010912';

it('marks the pending CVU as failed and logs an error when retries are exhausted', function (): void {
    DB::table('customers')->insert([
        'id' => JOB_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
    ]);
    DB::table('pending_cvus')->insert([
        'customer_id' => JOB_CUSTOMER_ID,
        'status' => 'pending',
        'attempts' => 6,
        'last_attempt_at' => '2026-11-16 10:00:00',
    ]);
    Log::spy();

    (new RetryCustomerCvuJob(JOB_CUSTOMER_ID, new NewCvu('Acme', JOB_CUSTOMER_CUIT, 'J')))->failed(new BankUnavailableException);

    $this->assertDatabaseHas('pending_cvus', ['customer_id' => JOB_CUSTOMER_ID, 'status' => 'failed']);
    Log::shouldHaveReceived('error')->once()->withArgs(
        fn (string $message, array $context): bool => ($context['customer_id'] ?? null) === JOB_CUSTOMER_ID
            && ! str_contains((string) json_encode($context), JOB_CUSTOMER_CUIT),
    );
});
