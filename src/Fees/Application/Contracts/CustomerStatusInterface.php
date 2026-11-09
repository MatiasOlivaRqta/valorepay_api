<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\Contracts;

interface CustomerStatusInterface
{
    public function isActive(string $customerId): bool;
}
