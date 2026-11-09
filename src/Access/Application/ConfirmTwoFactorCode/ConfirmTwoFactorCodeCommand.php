<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\ConfirmTwoFactorCode;

final readonly class ConfirmTwoFactorCodeCommand
{
    public function __construct(public string $adminId, public string $code) {}
}
