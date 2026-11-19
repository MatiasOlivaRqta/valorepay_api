<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmTwoFactorLinking;

final readonly class TwoFactorLinked
{
    /** @param list<string> $recoveryCodes */
    public function __construct(
        public string $token,
        public array $recoveryCodes,
    ) {}
}
