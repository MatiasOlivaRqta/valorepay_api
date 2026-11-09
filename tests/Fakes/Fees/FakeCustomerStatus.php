<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;

final class FakeCustomerStatus implements CustomerStatusInterface
{
    /** @param list<string> $activeCustomerIds */
    public function __construct(private readonly array $activeCustomerIds = []) {}

    public function isActive(string $customerId): bool
    {
        return in_array($customerId, $this->activeCustomerIds, true);
    }
}
