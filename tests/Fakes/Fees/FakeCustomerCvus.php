<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;

final class FakeCustomerCvus implements CustomerCvusInterface
{
    /**
     * @param  array<string, string>  $activeCvuOwners
     * @param  array<string, string>  $numbers
     */
    public function __construct(
        private readonly array $activeCvuOwners = [],
        private readonly array $numbers = [],
    ) {}

    public function isActiveForCustomer(string $customerId, string $cvuId): bool
    {
        return ($this->activeCvuOwners[$cvuId] ?? null) === $customerId;
    }

    public function numbersByIds(array $cvuIds): array
    {
        return array_intersect_key($this->numbers, array_flip($cvuIds));
    }
}
