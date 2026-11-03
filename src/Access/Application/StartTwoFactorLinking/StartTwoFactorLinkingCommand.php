<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\StartTwoFactorLinking;

final readonly class StartTwoFactorLinkingCommand
{
    public function __construct(
        public readonly string $adminId,
    ) {}
}
