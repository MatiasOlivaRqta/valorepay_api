<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Domain\Customer\Customer;

final class FakeCustomerAuditTrail implements CustomerAuditTrailInterface
{
    /** @var list<array{adminId: string, ipAddress: string, customerId: string}> */
    public array $recorded = [];

    /** @var list<array{adminId: string, ipAddress: string, customerId: string}> */
    public array $resent = [];

    /** @var list<array{adminId: string, ipAddress: string, customerId: string}> */
    public array $resendFailed = [];

    /** @var list<array{customerId: string, ipAddress: string, wasActive: bool, isActive: bool}> */
    public array $activated = [];

    public function recordCustomerActivated(Customer $before, Customer $after, string $ipAddress): void
    {
        $this->activated[] = [
            'customerId' => $after->id()->value,
            'ipAddress' => $ipAddress,
            'wasActive' => $before->active(),
            'isActive' => $after->active(),
        ];
    }

    public function recordCustomerCreated(string $adminId, string $ipAddress, Customer $customer): void
    {
        $this->recorded[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'customerId' => $customer->id()->value];
    }

    /** @var list<array{adminId: string, ipAddress: string, customerId: string}> */
    public array $deactivated = [];

    public function recordCustomerDeactivated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $this->deactivated[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'customerId' => $change->after->id()->value];
    }

    /** @var list<array{adminId: string, ipAddress: string, customerId: string}> */
    public array $reactivated = [];

    public function recordCustomerReactivated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $this->reactivated[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'customerId' => $change->after->id()->value];
    }

    /** @var list<array{adminId: string, ipAddress: string, customerId: string}> */
    public array $updated = [];

    public function recordCustomerUpdated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $this->updated[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'customerId' => $change->after->id()->value];
    }

    /** @var list<array{customerId: string, ipAddress: string}> */
    public array $emailConfirmed = [];

    public function recordCustomerEmailConfirmed(CustomerChange $change, string $ipAddress): void
    {
        $this->emailConfirmed[] = ['customerId' => $change->after->id()->value, 'ipAddress' => $ipAddress];
    }

    public function recordVerificationEmailResent(string $adminId, string $ipAddress, string $customerId): void
    {
        $this->resent[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'customerId' => $customerId];
    }

    public function recordVerificationEmailResendFailed(string $adminId, string $ipAddress, string $customerId): void
    {
        $this->resendFailed[] = ['adminId' => $adminId, 'ipAddress' => $ipAddress, 'customerId' => $customerId];
    }

    /** @var list<array{customerId: string, ipAddress: string}> */
    public array $loggedOut = [];

    public function recordCustomerLoggedOut(string $customerId, string $ipAddress): void
    {
        $this->loggedOut[] = ['customerId' => $customerId, 'ipAddress' => $ipAddress];
    }

    /** @var list<array{customerId: string, ipAddress: string}> */
    public array $recoveryCodeUsed = [];

    public function recordRecoveryCodeUsed(string $customerId, string $ipAddress): void
    {
        $this->recoveryCodeUsed[] = ['customerId' => $customerId, 'ipAddress' => $ipAddress];
    }
}
