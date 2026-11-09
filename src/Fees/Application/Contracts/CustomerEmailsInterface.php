<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\Contracts;

interface CustomerEmailsInterface
{
    /**
     * @param  list<string>  $customerIds
     * @return array<string, string>
     */
    public function emailsByIds(array $customerIds): array;
}
