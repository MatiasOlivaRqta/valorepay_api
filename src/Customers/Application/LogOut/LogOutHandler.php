<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\LogOut;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Domain\Customer\CustomerId;

final class LogOutHandler
{
    public function __construct(
        private readonly ClientTokensInterface $tokens,
        private readonly CustomerAuditTrailInterface $auditTrail,
    ) {}

    public function handle(LogOutCommand $command): void
    {
        $this->tokens->revokeAllTokens(new CustomerId($command->customerId));

        $this->auditTrail->recordCustomerLoggedOut($command->customerId, $command->ipAddress);
    }
}
