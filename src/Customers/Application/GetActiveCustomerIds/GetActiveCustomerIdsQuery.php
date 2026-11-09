<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetActiveCustomerIds;

final readonly class GetActiveCustomerIdsQuery
{
    /** @param list<string> $customerIds */
    public function __construct(public array $customerIds) {}
}
