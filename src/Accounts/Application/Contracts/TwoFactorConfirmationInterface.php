<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

interface TwoFactorConfirmationInterface
{
    public function confirm(string $adminId, string $code): void;
}
