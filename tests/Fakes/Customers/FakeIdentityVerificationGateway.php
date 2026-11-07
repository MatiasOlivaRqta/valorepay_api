<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\VerificationSession;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;

final class FakeIdentityVerificationGateway implements IdentityVerificationGatewayInterface
{
    public const LINK = 'https://verify.example.test/session/abc';

    public const SESSION_ID = '11111111-2222-4333-8444-555555555555';

    /** @var list<array{id: string, type: CustomerType}> */
    public array $requests = [];

    public bool $unavailable = false;

    public function createSession(CustomerId $customerId, CustomerType $type): VerificationSession
    {
        if ($this->unavailable) {
            throw new IdentityVerificationUnavailableException;
        }

        $this->requests[] = ['id' => $customerId->value, 'type' => $type];

        return new VerificationSession(self::SESSION_ID, self::LINK);
    }
}
