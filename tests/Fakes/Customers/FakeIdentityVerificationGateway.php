<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;

final class FakeIdentityVerificationGateway implements IdentityVerificationGatewayInterface
{
    public const LINK = 'https://verify.example.test/session/abc';

    /** @var list<array{id: string, type: CustomerType}> */
    public array $requests = [];

    public bool $unavailable = false;

    public function createLink(CustomerId $customerId, CustomerType $type): string
    {
        if ($this->unavailable) {
            throw new IdentityVerificationUnavailableException;
        }

        $this->requests[] = ['id' => $customerId->value, 'type' => $type];

        return self::LINK;
    }
}
