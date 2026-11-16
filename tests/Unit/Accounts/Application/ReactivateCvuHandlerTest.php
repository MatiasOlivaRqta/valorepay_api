<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeBankGateway;
use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\Contracts\CustomerAccountHolder;
use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException;
use ValorePay\Accounts\Application\ReactivateCvu\ReactivateCvuCommand;
use ValorePay\Accounts\Application\ReactivateCvu\ReactivateCvuHandler;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

function reactivateCustomersSpy(bool $deactivated = false): CustomerDirectoryInterface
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

function reactivateAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<array{string, string, string}> */
        public array $reactivations = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void {}


        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void
        {
            $this->reactivations[] = [$adminId, $ipAddress, $cvu->id()->value];
        }
    };
}

function reactivateSeededInactiveCvu(FakeCvuRepository $cvus): CvuId
{
    $id = CvuId::generate();
    $cvus->save(Cvu::open($id, 'customer-1', Provider::A, new CvuNumber(FakeBankGateway::CVU))->deactivate());

    return $id;
}

it('reactivates the CVU and records the audit entry', function (): void {
    $cvus = new FakeCvuRepository;
    $audit = reactivateAuditSpy();
    $id = reactivateSeededInactiveCvu($cvus);

    $cvu = (new ReactivateCvuHandler($cvus, reactivateCustomersSpy(), $audit))->handle(
        new ReactivateCvuCommand('admin-1', '203.0.113.10', 'customer-1', $id->value),
    );

    expect($cvu->isActive())->toBeTrue()
        ->and($cvus->cvus[$id->value]->isActive())->toBeTrue()
        ->and($audit->reactivations)->toBe([['admin-1', '203.0.113.10', $id->value]]);
});

it('fails for a deactivated customer', function (): void {
    $cvus = new FakeCvuRepository;
    $audit = reactivateAuditSpy();
    $id = reactivateSeededInactiveCvu($cvus);

    expect(fn () => (new ReactivateCvuHandler($cvus, reactivateCustomersSpy(true), $audit))->handle(
        new ReactivateCvuCommand('admin-1', '203.0.113.10', 'customer-1', $id->value),
    ))->toThrow(CustomerDeactivatedException::class);

    expect($cvus->cvus[$id->value]->isActive())->toBeFalse()
        ->and($audit->reactivations)->toBe([]);
});
