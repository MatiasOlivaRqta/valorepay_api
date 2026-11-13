<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetAccountHolder;

final readonly class GetAccountHolderQuery
{
    public function __construct(public string $customerId) {}
}
