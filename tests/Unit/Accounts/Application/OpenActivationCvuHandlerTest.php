<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use Tests\Fakes\Accounts\FakeCvuRetryScheduler;
use Tests\Fakes\Accounts\FakePendingCvuRepository;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\OpenActivationCvu\OpenActivationCvuCommand;
use ValorePay\Accounts\Application\OpenActivationCvu\OpenActivationCvuHandler;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuStatus;

const ACTIVATION_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->bank = new FakeBankGateway;
    $this->cvus = new FakeCvuRepository;
    $this->pendingCvus = new FakePendingCvuRepository;
    $this->scheduler = new FakeCvuRetryScheduler;
});

function openActivationCvu(): void
{
    (new OpenActivationCvuHandler(
        new OpenCustomerCvuHandler(test()->cvus, test()->bank),
        test()->pendingCvus,
        test()->scheduler,
    ))->handle(new OpenActivationCvuCommand(ACTIVATION_CUSTOMER_ID, new NewCvu('Acme', '30500010912', 'J')));
}

it('registers a pending CVU and schedules a retry when the bank is unavailable', function (): void {
    $this->bank->createFailure = new BankUnavailableException;

    openActivationCvu();

    $pending = $this->pendingCvus->findByCustomer(ACTIVATION_CUSTOMER_ID);
    expect($this->cvus->cvus)->toBe([])
        ->and($pending?->status())->toBe(PendingCvuStatus::Pending)
        ->and($pending?->attempts())->toBe(1)
        ->and($this->scheduler->scheduled)->toEqual([
            ['customerId' => ACTIVATION_CUSTOMER_ID, 'newCvu' => new NewCvu('Acme', '30500010912', 'J')],
        ]);
});

it('does not register a pending CVU when the bank responds', function (): void {
    openActivationCvu();

    expect($this->cvus->cvus)->toHaveCount(1)
        ->and($this->pendingCvus->pendingCvus)->toBe([])
        ->and($this->scheduler->scheduled)->toBe([]);
});

it('keeps the CVU pending when both banks refuse', function (): void {
    $this->bank->createFailure = new BankRejectedException;

    openActivationCvu();

    expect($this->cvus->cvus)->toBe([])
        ->and($this->pendingCvus->findByCustomer(ACTIVATION_CUSTOMER_ID)?->status())->toBe(PendingCvuStatus::Pending)
        ->and($this->scheduler->scheduled)->toHaveCount(1);
});
