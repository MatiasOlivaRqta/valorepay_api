<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

interface CustomerDirectoryInterface
{
    public function exists(string $customerId): bool;

    public function isDeactivated(string $customerId): bool;

    public function accountHolder(string $customerId): ?CustomerAccountHolder;
}
