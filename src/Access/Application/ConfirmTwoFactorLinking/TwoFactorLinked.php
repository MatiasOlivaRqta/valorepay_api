<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\ConfirmTwoFactorLinking;

use ValorePay\Access\Application\LogIn\IssuedToken;

final readonly class TwoFactorLinked
{
    /** @param list<string> $recoveryCodes */
    public function __construct(
        public IssuedToken $token,
        public array $recoveryCodes,
    ) {}
}
