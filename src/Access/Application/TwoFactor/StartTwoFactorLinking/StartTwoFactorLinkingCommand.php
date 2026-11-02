<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking;

final readonly class StartTwoFactorLinkingCommand
{
    public function __construct(
        public readonly string $adminId,
    ) {}
}
