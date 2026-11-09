<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\Contracts;

interface CustomerStatusInterface
{
    public function isActive(string $customerId): bool;

    /**
     * @param  list<string>  $customerIds
     * @return list<string>
     */
    public function activeIds(array $customerIds): array;
}
