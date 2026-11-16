<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Accounts\Application\Contracts\CustomerAccountHolder;
use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Accounts\Application\DeactivateCvu\DeactivateCvuCommand;
use ValorePay\Accounts\Application\DeactivateCvu\DeactivateCvuHandler;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

function deactivateConfirmationSpy(bool $valid = true): TwoFactorConfirmationInterface
{
    return new class($valid) implements TwoFactorConfirmationInterface
    {
        /** @var list<array{string, string}> */
        public array $confirmations = [];

        public function __construct(private readonly bool $valid) {}

        public function confirm(string $adminId, string $code): void
        {
            $this->confirmations[] = [$adminId, $code];

            if (! $this->valid) {
                throw new InvalidTwoFactorCodeException;
            }
        }
    };
}

function deactivateCustomersSpy(bool $deactivated = false): CustomerDirectoryInterface
{
    return new class($deactivated) implements CustomerDirectoryInterface
    {
        public function __construct(private readonly bool $deactivated) {}

        public function exists(string $customerId): bool
        {
            return true;
        }

        public function accountHolder(string $customerId): ?CustomerAccountHolder
        {
            return null;
        }

        public function isDeactivated(string $customerId): bool
        {
            return $this->deactivated;
        }
    };
}

function deactivateAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<array{string, string, string}> */
        public array $deactivations = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void
        {
            $this->deactivations[] = [$adminId, $ipAddress, $cvu->id()->value];
        }

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void {}


        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}
    };
}

function deactivateSeededCvu(FakeCvuRepository $cvus): CvuId
{
    $id = CvuId::generate();
    $cvus->save(Cvu::open($id, 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU)));

    return $id;
}

it('deactivates the CVU after confirming the TOTP and records the audit entry', function (): void {
    $cvus = new FakeCvuRepository;
    $confirmation = deactivateConfirmationSpy();
    $audit = deactivateAuditSpy();
    $id = deactivateSeededCvu($cvus);

    $cvu = (new DeactivateCvuHandler($cvus, deactivateCustomersSpy(), $confirmation, $audit))->handle(
        new DeactivateCvuCommand('admin-1', '203.0.113.10', 'customer-1', $id->value, '123456'),
    );

    expect($cvu->isActive())->toBeFalse()
        ->and($confirmation->confirmations)->toBe([['admin-1', '123456']])
        ->and($cvus->cvus[$id->value]->isActive())->toBeFalse()
        ->and($audit->deactivations)->toBe([['admin-1', '203.0.113.10', $id->value]]);
});

it('keeps the CVU active when the TOTP code is invalid', function (): void {
    $cvus = new FakeCvuRepository;
    $audit = deactivateAuditSpy();
    $id = deactivateSeededCvu($cvus);

    expect(fn () => (new DeactivateCvuHandler($cvus, deactivateCustomersSpy(), deactivateConfirmationSpy(false), $audit))->handle(
        new DeactivateCvuCommand('admin-1', '203.0.113.10', 'customer-1', $id->value, '000000'),
    ))->toThrow(InvalidTwoFactorCodeException::class);

    expect($cvus->cvus[$id->value]->isActive())->toBeTrue()
        ->and($audit->deactivations)->toBe([]);
});

it('fails with CustomerDeactivated and changes nothing', function (): void {
    $cvus = new FakeCvuRepository;
    $confirmation = deactivateConfirmationSpy();
    $audit = deactivateAuditSpy();
    $id = deactivateSeededCvu($cvus);

    expect(fn () => (new DeactivateCvuHandler($cvus, deactivateCustomersSpy(true), $confirmation, $audit))->handle(
        new DeactivateCvuCommand('admin-1', '203.0.113.10', 'customer-1', $id->value, '123456'),
    ))->toThrow(CustomerDeactivatedException::class);

    expect($cvus->cvus[$id->value]->isActive())->toBeTrue()
        ->and($confirmation->confirmations)->toBe([])
        ->and($audit->deactivations)->toBe([]);
});

it("fails with CvuNotFound for another customer's CVU and changes nothing", function (): void {
    $cvus = new FakeCvuRepository;
    $confirmation = deactivateConfirmationSpy();
    $audit = deactivateAuditSpy();
    $id = deactivateSeededCvu($cvus);

    expect(fn () => (new DeactivateCvuHandler($cvus, deactivateCustomersSpy(), $confirmation, $audit))->handle(
        new DeactivateCvuCommand('admin-1', '203.0.113.10', 'customer-2', $id->value, '123456'),
    ))->toThrow(CvuNotFoundException::class);

    expect($cvus->cvus[$id->value]->isActive())->toBeTrue()
        ->and($confirmation->confirmations)->toBe([])
        ->and($audit->deactivations)->toBe([]);
});
