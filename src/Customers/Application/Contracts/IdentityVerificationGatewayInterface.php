<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;

interface IdentityVerificationGatewayInterface
{
    public function createSession(CustomerId $customerId, CustomerType $type): VerificationSession;
}
