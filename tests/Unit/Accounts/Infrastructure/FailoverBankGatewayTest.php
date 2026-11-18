<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Support\Carbon;
use Tests\Fakes\Accounts\FakeBankGateway;
use ValorePay\Accounts\Application\Contracts\CreatedBankCvu;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;
use ValorePay\Accounts\Infrastructure\Bank\CircuitBreaker;
use ValorePay\Accounts\Infrastructure\Bank\FailoverBankGateway;

beforeEach(function (): void {
    Carbon::setTestNow('2026-11-16 10:00:00');
    $this->bankA = new FakeBankGateway(Provider::A);
    $this->bankB = new FakeBankGateway(Provider::B);
    $this->failover = new FailoverBankGateway(
        ['A' => $this->bankA, 'B' => $this->bankB],
        new CircuitBreaker(new Repository(new ArrayStore), failureThreshold: 3, openSeconds: 30),
    );
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function createCvuThroughFailover(): CreatedBankCvu
{
    return test()->failover->createCvu(new NewCvu('Acme', '30500010912', 'J'));
}

it('creates the CVU in bank B when bank A refuses the connection', function (): void {
    $this->bankA->createFailure = new BankRejectedException;

    expect(createCvuThroughFailover())->toEqual(new CreatedBankCvu(new CvuNumber(FakeBankGateway::CVU), Provider::B))
        ->and($this->bankB->createdCvus)->toHaveCount(1);
});

it('creates the CVU in bank A while it is up', function (): void {
    expect(createCvuThroughFailover()->provider)->toBe(Provider::A)
        ->and($this->bankB->createAttempts)->toBe(0);
});

it('skips bank A while its circuit is open and tries it again after 30 s', function (): void {
    $this->bankA->createFailure = new BankRejectedException;
    createCvuThroughFailover();
    createCvuThroughFailover();
    createCvuThroughFailover();

    expect(createCvuThroughFailover()->provider)->toBe(Provider::B)
        ->and($this->bankA->createAttempts)->toBe(3);

    $this->bankA->createFailure = null;
    Carbon::setTestNow('2026-11-16 10:00:31');

    expect(createCvuThroughFailover()->provider)->toBe(Provider::A)
        ->and($this->bankA->createAttempts)->toBe(4);
});

it('does not fail over to bank B when bank A times out', function (): void {
    $this->bankA->createFailure = new BankUnavailableException;

    expect(fn () => createCvuThroughFailover())->toThrow(BankUnavailableException::class)
        ->and($this->bankB->createAttempts)->toBe(0);
});

it('throws BankRejectedException when every bank refuses', function (): void {
    $this->bankA->createFailure = new BankRejectedException;
    $this->bankB->createFailure = new BankRejectedException;

    createCvuThroughFailover();
})->throws(BankRejectedException::class);

it('assigns the alias in the bank that holds the CVU', function (): void {
    $this->failover->assignAlias(Provider::B, new CvuNumber(FakeBankGateway::CVU), new Alias('rio.mesa.nube'));

    expect($this->bankB->aliasAttempts)->toBe(['rio.mesa.nube'])
        ->and($this->bankA->aliasAttempts)->toBe([]);
});

function isAliasTakenThroughFailover(): bool
{
    return test()->failover->isAliasTaken(new Alias('acme.pagos'));
}

it('checks the alias in bank B when bank A refuses the connection', function (): void {
    $this->bankA->aliasLookupFailure = new BankRejectedException;
    $this->bankB->aliasTaken = true;

    expect(isAliasTakenThroughFailover())->toBeTrue()
        ->and($this->bankB->aliasLookupAttempts)->toBe(1);
});

it('checks the alias in bank B when bank A times out', function (): void {
    $this->bankA->aliasLookupFailure = new BankUnavailableException;

    expect(isAliasTakenThroughFailover())->toBeFalse()
        ->and($this->bankB->aliasLookupAttempts)->toBe(1);
});

it('skips bank A for the alias check while its circuit is open', function (): void {
    $this->bankA->aliasLookupFailure = new BankRejectedException;
    isAliasTakenThroughFailover();
    isAliasTakenThroughFailover();
    isAliasTakenThroughFailover();

    isAliasTakenThroughFailover();

    expect($this->bankA->aliasLookupAttempts)->toBe(3)
        ->and($this->bankB->aliasLookupAttempts)->toBe(4);
});

it('throws BankRejectedException when no bank can check the alias', function (): void {
    $this->bankA->aliasLookupFailure = new BankUnavailableException;
    $this->bankB->aliasLookupFailure = new BankRejectedException;

    isAliasTakenThroughFailover();
})->throws(BankRejectedException::class);
