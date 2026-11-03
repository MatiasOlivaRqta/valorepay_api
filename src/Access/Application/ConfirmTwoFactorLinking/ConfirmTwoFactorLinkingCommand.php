<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\ConfirmTwoFactorLinking;

final readonly class ConfirmTwoFactorLinkingCommand
{
    public function __construct(
        public readonly string $adminId,
        public readonly string $code,
    ) {}
}
