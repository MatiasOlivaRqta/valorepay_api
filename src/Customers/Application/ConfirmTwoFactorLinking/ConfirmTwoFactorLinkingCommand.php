<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmTwoFactorLinking;

final readonly class ConfirmTwoFactorLinkingCommand
{
    public function __construct(
        public string $customerId,
        public string $code,
    ) {}
}
