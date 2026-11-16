<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\Contracts;

interface CustomerCvusInterface
{
    public function isActiveForCustomer(string $customerId, string $cvuId): bool;

    /**
     * @param  list<string>  $cvuIds
     * @return array<string, string>
     */
    public function numbersByIds(array $cvuIds): array;
}
