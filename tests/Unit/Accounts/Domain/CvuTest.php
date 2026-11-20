<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyActiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyClosedException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyInactiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuNotDeactivatedWithCustomerException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\InsufficientBalanceException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\InvalidAmountException;
use ValorePay\Accounts\Domain\Cvu\Provider;

function domainCvu(): Cvu
{
    return Cvu::open(CvuId::generate(), 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->assignAlias(new Alias('old.alias'));
}

it('deactivates an active CVU and reactivates an inactive one', function (): void {
    $active = domainCvu();

    $inactive = $active->deactivate();
    $reactivated = $inactive->reactivate();

    expect($inactive->isActive())->toBeFalse()
        ->and($inactive->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($inactive->alias()?->value)->toBe('old.alias')
        ->and($active->isActive())->toBeTrue()
        ->and($reactivated->isActive())->toBeTrue()
        ->and($reactivated->number()->value)->toBe(FakeBankGateway::CVU)
        ->and($reactivated->alias()?->value)->toBe('old.alias');
});

it('fails when deactivating an inactive CVU', function (): void {
    domainCvu()->deactivate()->deactivate();
})->throws(CvuAlreadyInactiveException::class);

it('fails when reactivating an active CVU', function (): void {
    domainCvu()->reactivate();
})->throws(CvuAlreadyActiveException::class);

it('closes an active CVU', function (): void {
    $closedAt = new DateTimeImmutable('2026-11-16 10:00:00');

    $closed = domainCvu()->close($closedAt);

    expect($closed->isClosed())->toBeTrue()
        ->and($closed->isActive())->toBeFalse()
        ->and($closed->closedAt())->toEqual($closedAt)
        ->and($closed->number()->value)->toBe(FakeBankGateway::CVU);
});

it('closes a deactivated CVU', function (): void {
    $closed = domainCvu()->deactivate()->close(new DateTimeImmutable('2026-11-16 10:00:00'));

    expect($closed->isClosed())->toBeTrue()
        ->and($closed->isActive())->toBeFalse();
});

it('cannot close, deactivate or reactivate a closed CVU', function (Closure $change): void {
    $change(domainCvu()->close(new DateTimeImmutable('2026-11-16 10:00:00')));
})->with([
    'close' => [fn (Cvu $cvu) => $cvu->close(new DateTimeImmutable('2026-11-16 11:00:00'))],
    'deactivate' => [fn (Cvu $cvu) => $cvu->deactivate()],
    'reactivate' => [fn (Cvu $cvu) => $cvu->reactivate()],
])->throws(CvuAlreadyClosedException::class);

it('is not closed when only deactivated', function (): void {
    expect(domainCvu()->deactivate()->isClosed())->toBeFalse()
        ->and(domainCvu()->deactivate()->closedAt())->toBeNull();
});

it('reactivates with the customer a CVU deactivated with the customer', function (): void {
    $deactivated = domainCvu()->deactivateWithCustomer();

    $reactivated = $deactivated->reactivateWithCustomer();

    expect($deactivated->isActive())->toBeFalse()
        ->and($deactivated->isDeactivatedWithCustomer())->toBeTrue()
        ->and($reactivated->isActive())->toBeTrue()
        ->and($reactivated->isDeactivatedWithCustomer())->toBeFalse();
});

it('cannot reactivate with the customer a manually deactivated CVU', function (): void {
    domainCvu()->deactivate()->reactivateWithCustomer();
})->throws(CvuNotDeactivatedWithCustomerException::class);

it('clears the customer mark when reactivated manually or closed', function (): void {
    $reactivated = domainCvu()->deactivateWithCustomer()->reactivate();
    $closed = domainCvu()->deactivateWithCustomer()->close(new DateTimeImmutable('2026-11-16 10:00:00'));

    expect($reactivated->isDeactivatedWithCustomer())->toBeFalse()
        ->and($closed->isDeactivatedWithCustomer())->toBeFalse();
});

it('debits and credits the balance', function (): void {
    $cvu = domainCvu()->credit(100000)->debit(40000);

    expect($cvu->balanceInCents())->toBe(60000);
});

it('rejects a debit above the balance', function (): void {
    domainCvu()->credit(100000)->debit(100001);
})->throws(InsufficientBalanceException::class);

it('rejects debits and credits of zero or less', function (Closure $move): void {
    $move(domainCvu()->credit(100000));
})->with([
    'debit zero' => [fn (Cvu $cvu) => $cvu->debit(0)],
    'credit negative' => [fn (Cvu $cvu) => $cvu->credit(-1)],
])->throws(InvalidAmountException::class);
