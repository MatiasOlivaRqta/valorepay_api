<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use Tests\Fakes\Accounts\FakePendingCvuRepository;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Application\RetryCustomerCvu\RetryCustomerCvuCommand;
use ValorePay\Accounts\Application\RetryCustomerCvu\RetryCustomerCvuHandler;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvu;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuStatus;

const RETRY_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->bank = new FakeBankGateway;
    $this->cvus = new FakeCvuRepository;
    $this->pendingCvus = new FakePendingCvuRepository;
    $this->pendingCvus->save(PendingCvu::register(RETRY_CUSTOMER_ID, new DateTimeImmutable('2026-11-16 10:00:00')));
    $this->handler = new RetryCustomerCvuHandler(new OpenCustomerCvuHandler($this->cvus, $this->bank), $this->pendingCvus);
});

function retryCustomerCvu(): void
{
    test()->handler->handle(new RetryCustomerCvuCommand(RETRY_CUSTOMER_ID, new NewCvu('Acme', '30500010912', 'J')));
}

it('removes the pending CVU once the CVU is opened', function (): void {
    retryCustomerCvu();

    expect($this->cvus->cvus)->toHaveCount(1)
        ->and($this->pendingCvus->findByCustomer(RETRY_CUSTOMER_ID))->toBeNull();
});

it('records the attempt and rethrows when the bank is still unavailable', function (): void {
    $this->bank->createFailure = new BankUnavailableException;

    expect(fn () => retryCustomerCvu())->toThrow(BankUnavailableException::class);

    $pending = $this->pendingCvus->findByCustomer(RETRY_CUSTOMER_ID);
    expect($this->cvus->cvus)->toBe([])
        ->and($pending?->status())->toBe(PendingCvuStatus::Pending)
        ->and($pending?->attempts())->toBe(2);
});

it('marks the pending CVU as failed', function (): void {
    $this->handler->fail(RETRY_CUSTOMER_ID);

    expect($this->pendingCvus->findByCustomer(RETRY_CUSTOMER_ID)?->status())->toBe(PendingCvuStatus::Failed);
});

it('does not create a CVU when the CUIT lookup is rejected', function (): void {
    $this->bank->lookupFailure = new BankRejectedException;

    expect(fn () => retryCustomerCvu())->toThrow(BankRejectedException::class);

    expect($this->bank->createAttempts)->toBe(0)
        ->and($this->cvus->cvus)->toBe([])
        ->and($this->pendingCvus->findByCustomer(RETRY_CUSTOMER_ID)?->attempts())->toBe(2);
});
