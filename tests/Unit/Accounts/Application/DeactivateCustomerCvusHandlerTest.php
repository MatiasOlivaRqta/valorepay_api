<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\DeactivateCustomerCvus\DeactivateCustomerCvusCommand;
use ValorePay\Accounts\Application\DeactivateCustomerCvus\DeactivateCustomerCvusHandler;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

function deactivateAllAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<string> */
        public array $deactivatedIds = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void
        {
            $this->deactivatedIds[] = $cvu->id()->value;
        }

        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void {}
    };
}

function seedDeactivateAllCvu(string $number, string $customerId = 'customer-1'): Cvu
{
    return Cvu::open(CvuId::generate(), $customerId, Provider::A, new CvuNumber($number));
}

it('deactivates the active CVUs and skips the inactive and closed ones', function (): void {
    $cvus = new FakeCvuRepository;
    $audit = deactivateAllAuditSpy();
    $active = seedDeactivateAllCvu('0000123400000000000001');
    $inactive = seedDeactivateAllCvu('0000123400000000000002')->deactivate();
    $closed = seedDeactivateAllCvu('0000123400000000000003')->close(new DateTimeImmutable('2026-11-10 10:00:00'));
    $otherCustomer = seedDeactivateAllCvu('0000123400000000000004', 'customer-2');
    foreach ([$active, $inactive, $closed, $otherCustomer] as $cvu) {
        $cvus->save($cvu);
    }

    (new DeactivateCustomerCvusHandler($cvus, $audit))->handle(
        new DeactivateCustomerCvusCommand('admin-1', '203.0.113.10', 'customer-1'),
    );

    expect($cvus->cvus[$active->id()->value]->isActive())->toBeFalse()
        ->and($cvus->cvus[$active->id()->value]->isClosed())->toBeFalse()
        ->and($cvus->cvus[$closed->id()->value]->isClosed())->toBeTrue()
        ->and($cvus->cvus[$otherCustomer->id()->value]->isActive())->toBeTrue()
        ->and($audit->deactivatedIds)->toBe([$active->id()->value]);
});
