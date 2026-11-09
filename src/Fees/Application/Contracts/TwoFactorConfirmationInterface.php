<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\Contracts;

interface TwoFactorConfirmationInterface
{
    public function confirm(string $adminId, string $code): void;
}
