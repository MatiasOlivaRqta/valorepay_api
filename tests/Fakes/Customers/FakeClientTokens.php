<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Domain\Customer\CustomerId;

final class FakeClientTokens implements ClientTokensInterface
{
    /** @var list<string> */
    public array $revokedTwoFactorFor = [];

    public function issueTwoFactorToken(CustomerId $customerId): string
    {
        return 'two-factor-token:'.$customerId->value;
    }

    public function issueClientToken(CustomerId $customerId): string
    {
        return 'client-token:'.$customerId->value;
    }

    public function revokeTwoFactorTokens(CustomerId $customerId): void
    {
        $this->revokedTwoFactorFor[] = $customerId->value;
    }

    /** @var list<string> */
    public array $revokedAllFor = [];

    public function revokeAllTokens(CustomerId $customerId): void
    {
        $this->revokedAllFor[] = $customerId->value;
    }
}
