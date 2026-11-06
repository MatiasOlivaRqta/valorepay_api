<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;

interface IdentityVerificationGatewayInterface
{
    public function createLink(CustomerId $customerId, CustomerType $type): string;
}
