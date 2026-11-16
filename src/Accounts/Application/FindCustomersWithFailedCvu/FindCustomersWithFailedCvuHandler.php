<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\FindCustomersWithFailedCvu;

use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;

final class FindCustomersWithFailedCvuHandler
{
    public function __construct(private readonly PendingCvuRepositoryInterface $pendingCvus) {}

    /**
     * @param  list<string>  $customerIds
     * @return list<string>
     */
    public function handle(array $customerIds): array
    {
        if ($customerIds === []) {
            return [];
        }

        return $this->pendingCvus->failedAmong($customerIds);
    }
}
