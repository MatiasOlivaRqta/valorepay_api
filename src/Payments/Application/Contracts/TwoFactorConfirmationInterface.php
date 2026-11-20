<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

interface TwoFactorConfirmationInterface
{
    public function confirm(string $customerId, string $code): void;
}
