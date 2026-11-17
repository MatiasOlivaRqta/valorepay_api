<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;

final class FakeCustomerStatus implements CustomerStatusInterface
{
    /** @var list<list<string>> */
    public array $activeIdsRequests = [];

    /**
     * @param  list<string>  $activeCustomerIds
     * @param  list<string>  $inactiveCustomerIds
     */
    public function __construct(
        private readonly array $activeCustomerIds = [],
        private readonly array $inactiveCustomerIds = [],
    ) {}

    public function exists(string $customerId): bool
    {
        return in_array($customerId, [...$this->activeCustomerIds, ...$this->inactiveCustomerIds], true);
    }

    public function isActive(string $customerId): bool
    {
        return in_array($customerId, $this->activeCustomerIds, true);
    }

    public function activeIds(array $customerIds): array
    {
        $this->activeIdsRequests[] = $customerIds;

        return array_values(array_intersect($customerIds, $this->activeCustomerIds));
    }
}
