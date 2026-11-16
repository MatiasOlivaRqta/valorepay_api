<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerCvuStatusInterface
{
    /**
     * @param  list<string>  $customerIds
     * @return list<string>
     */
    public function failedAmong(array $customerIds): array;
}
