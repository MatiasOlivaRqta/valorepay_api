<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Accounts\Application\CloseCvu\CloseCvuCommand;
use ValorePay\Accounts\Application\CloseCvu\CloseCvuHandler;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

function closeConfirmationSpy(bool $valid = true): TwoFactorConfirmationInterface
{
    return new class($valid) implements TwoFactorConfirmationInterface
    {
        public function __construct(private readonly bool $valid) {}

        public function confirm(string $adminId, string $code): void
        {
            if (! $this->valid) {
                throw new InvalidTwoFactorCodeException;
            }
        }
    };
}

function closeAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<array{string, string, string}> */
        public array $closures = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void
        {
            $this->closures[] = [$adminId, $ipAddress, $cvu->id()->value];
        }
    };
}

beforeEach(function (): void {
    $this->cvus = new FakeCvuRepository;
    $this->bank = new FakeBankGateway;
    $this->audit = closeAuditSpy();
    $this->cvuId = CvuId::generate();
    $this->cvus->save(Cvu::open($this->cvuId, 'customer-1', Provider::B, new CvuNumber(FakeBankGateway::CVU)));
});

function closeCvuWith(bool $validCode = true, string $customerId = 'customer-1'): Cvu
{
    return (new CloseCvuHandler(test()->cvus, test()->bank, closeConfirmationSpy($validCode), test()->audit))->handle(
        new CloseCvuCommand('admin-1', '203.0.113.10', $customerId, test()->cvuId->value, '123456'),
    );
}

it('closes the CVU in its own bank and saves it', function (): void {
    $cvu = closeCvuWith();

    expect($cvu->isClosed())->toBeTrue()
        ->and($this->cvus->cvus[$this->cvuId->value]->isClosed())->toBeTrue()
        ->and($this->bank->closedCvus)->toEqual([[Provider::B, FakeBankGateway::CVU]])
        ->and($this->audit->closures)->toBe([['admin-1', '203.0.113.10', $this->cvuId->value]]);
});

it('leaves the CVU unchanged when the bank fails', function (): void {
    $this->bank->closeFailure = new BankRejectedException;

    expect(fn () => closeCvuWith())->toThrow(BankRejectedException::class);

    expect($this->cvus->cvus[$this->cvuId->value]->isClosed())->toBeFalse()
        ->and($this->cvus->cvus[$this->cvuId->value]->isActive())->toBeTrue()
        ->and($this->audit->closures)->toBe([]);
});

it('does not touch the bank when the TOTP code is invalid', function (): void {
    expect(fn () => closeCvuWith(validCode: false))->toThrow(InvalidTwoFactorCodeException::class);

    expect($this->bank->closedCvus)->toBe([])
        ->and($this->cvus->cvus[$this->cvuId->value]->isClosed())->toBeFalse();
});

it("fails with CvuNotFound for another customer's CVU and touches nothing", function (): void {
    expect(fn () => closeCvuWith(customerId: 'customer-2'))->toThrow(CvuNotFoundException::class);

    expect($this->bank->closedCvus)->toBe([]);
});
