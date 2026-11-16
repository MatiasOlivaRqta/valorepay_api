<?php

declare(strict_types=1);

use Tests\Fakes\Accounts\FakeCvuRepository;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\ReactivateCustomerCvus\ReactivateCustomerCvusCommand;
use ValorePay\Accounts\Application\ReactivateCustomerCvus\ReactivateCustomerCvusHandler;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Provider;

function reactivateAllAuditSpy(): CvuAuditTrailInterface
{
    return new class implements CvuAuditTrailInterface
    {
        /** @var list<string> */
        public array $reactivatedIds = [];

        public function recordCvuOpened(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuAliasChanged(string $adminId, string $ipAddress, ?Alias $previous, Cvu $cvu): void {}

        public function recordCvuDeactivated(string $adminId, string $ipAddress, Cvu $cvu): void {}

        public function recordCvuReactivated(string $adminId, string $ipAddress, Cvu $cvu): void
        {
            $this->reactivatedIds[] = $cvu->id()->value;
        }

        public function recordCvuClosed(string $adminId, string $ipAddress, Cvu $cvu): void {}
    };
}

function reactivateAllCvu(string $number, string $customerId = 'customer-1'): Cvu
{
    return Cvu::open(CvuId::generate(), $customerId, Provider::A, new CvuNumber($number));
}

it('reactivates only the CVUs deactivated with the customer', function (): void {
    $cvus = new FakeCvuRepository;
    $audit = reactivateAllAuditSpy();
    $withCustomer = reactivateAllCvu('0000123400000000000001')->deactivateWithCustomer();
    $manual = reactivateAllCvu('0000123400000000000002')->deactivate();
    $closed = reactivateAllCvu('0000123400000000000003')->close(new DateTimeImmutable('2026-11-10 10:00:00'));
    $otherCustomer = reactivateAllCvu('0000123400000000000004', 'customer-2')->deactivateWithCustomer();
    foreach ([$withCustomer, $manual, $closed, $otherCustomer] as $cvu) {
        $cvus->save($cvu);
    }

    (new ReactivateCustomerCvusHandler($cvus, $audit))->handle(
        new ReactivateCustomerCvusCommand('admin-1', '203.0.113.10', 'customer-1'),
    );

    expect($cvus->cvus[$withCustomer->id()->value]->isActive())->toBeTrue()
        ->and($cvus->cvus[$withCustomer->id()->value]->isDeactivatedWithCustomer())->toBeFalse()
        ->and($cvus->cvus[$manual->id()->value]->isActive())->toBeFalse()
        ->and($cvus->cvus[$closed->id()->value]->isClosed())->toBeTrue()
        ->and($cvus->cvus[$otherCustomer->id()->value]->isActive())->toBeFalse()
        ->and($audit->reactivatedIds)->toBe([$withCustomer->id()->value]);
});
