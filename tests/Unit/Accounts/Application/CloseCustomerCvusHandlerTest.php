<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\CloseCustomerCvus\CloseCustomerCvusCommand;
use ValorePay\Accounts\Application\CloseCustomerCvus\CloseCustomerCvusHandler;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

const CLOSE_ALL_FIRST_CVU = '0000123400000000000001';
const CLOSE_ALL_SECOND_CVU = '0000123400000000000002';
const CLOSE_ALL_CLOSED_CVU = '0000123400000000000003';
const CLOSE_ALL_OTHER_CUSTOMER_CVU = '0000123400000000000004';

function closeAllAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<string> */
        public array $closedNumbers = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void
        {
            $this->closedNumbers[] = $cvu->number()->value;
        }
    };
}

function seedCloseAllCvu(string $number, string $customerId = 'customer-1', Provider $provider = Provider::A): Cvu
{
    $cvu = Cvu::open(CvuId::generate(), $customerId, $provider, new CvuNumber($number));
    test()->cvus->save($cvu);

    return $cvu;
}

function closeCvuByNumber(string $number): ?Cvu
{
    foreach (test()->cvus->cvus as $cvu) {
        if ($cvu->number()->value === $number) {
            return $cvu;
        }
    }

    return null;
}

beforeEach(function (): void {
    $this->cvus = new FakeCvuRepository;
    $this->bank = new FakeBankGateway;
    $this->audit = closeAllAuditSpy();
    seedCloseAllCvu(CLOSE_ALL_FIRST_CVU);
    seedCloseAllCvu(CLOSE_ALL_SECOND_CVU, provider: Provider::B);
    seedCloseAllCvu(CLOSE_ALL_OTHER_CUSTOMER_CVU, customerId: 'customer-2');
});

function closeCustomerCvus(): void
{
    (new CloseCustomerCvusHandler(test()->cvus, test()->bank, test()->audit))->handle(
        new CloseCustomerCvusCommand('admin-1', '203.0.113.10', 'customer-1'),
    );
}

it('closes each open CVU of the customer in its bank', function (): void {
    closeCustomerCvus();

    expect($this->bank->closedCvus)->toEqual([[Provider::A, CLOSE_ALL_FIRST_CVU], [Provider::B, CLOSE_ALL_SECOND_CVU]])
        ->and(closeCvuByNumber(CLOSE_ALL_FIRST_CVU)?->isClosed())->toBeTrue()
        ->and(closeCvuByNumber(CLOSE_ALL_SECOND_CVU)?->isClosed())->toBeTrue()
        ->and(closeCvuByNumber(CLOSE_ALL_OTHER_CUSTOMER_CVU)?->isClosed())->toBeFalse()
        ->and($this->audit->closedNumbers)->toBe([CLOSE_ALL_FIRST_CVU, CLOSE_ALL_SECOND_CVU]);
});

it('skips the CVUs that are already closed', function (): void {
    $this->cvus->save(seedCloseAllCvu(CLOSE_ALL_CLOSED_CVU)->close(new DateTimeImmutable('2026-11-10 10:00:00')));

    closeCustomerCvus();

    expect($this->bank->closedCvus)->toEqual([[Provider::A, CLOSE_ALL_FIRST_CVU], [Provider::B, CLOSE_ALL_SECOND_CVU]])
        ->and($this->audit->closedNumbers)->not->toContain(CLOSE_ALL_CLOSED_CVU);
});

it('stops at the first bank failure leaving the previous CVUs closed', function (): void {
    $this->bank->closeFailure = new BankRejectedException;
    $this->bank->closesBeforeFailure = 1;

    expect(fn () => closeCustomerCvus())->toThrow(BankRejectedException::class);

    expect(closeCvuByNumber(CLOSE_ALL_FIRST_CVU)?->isClosed())->toBeTrue()
        ->and(closeCvuByNumber(CLOSE_ALL_SECOND_CVU)?->isClosed())->toBeFalse()
        ->and($this->audit->closedNumbers)->toBe([CLOSE_ALL_FIRST_CVU]);
});
