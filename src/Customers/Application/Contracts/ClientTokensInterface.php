<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

use ValorePay\Customers\Domain\Customer\CustomerId;

interface ClientTokensInterface
{
    public function issueTwoFactorToken(CustomerId $customerId): string;

    public function issueClientToken(CustomerId $customerId): string;

    public function revokeTwoFactorTokens(CustomerId $customerId): void;

    public function revokeAllTokens(CustomerId $customerId): void;
}
