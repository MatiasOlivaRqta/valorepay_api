<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

use ValorePay\Customers\Domain\Customer\Customer;

interface CustomerAuditTrailInterface
{
    public function recordCustomerCreated(string $adminId, string $ipAddress, Customer $customer): void;

    public function recordCustomerActivated(Customer $before, Customer $after, string $ipAddress): void;

    public function recordCustomerEmailConfirmed(CustomerChange $change, string $ipAddress): void;

    public function recordCustomerLoggedOut(string $customerId, string $ipAddress): void;

    public function recordRecoveryCodeUsed(string $customerId, string $ipAddress): void;

    public function recordCustomerDeactivated(string $adminId, string $ipAddress, CustomerChange $change): void;

    public function recordCustomerUpdated(string $adminId, string $ipAddress, CustomerChange $change): void;

    public function recordCustomerReactivated(string $adminId, string $ipAddress, CustomerChange $change): void;

    public function recordVerificationEmailResent(string $adminId, string $ipAddress, string $customerId): void;

    public function recordVerificationEmailResendFailed(string $adminId, string $ipAddress, string $customerId): void;
}
