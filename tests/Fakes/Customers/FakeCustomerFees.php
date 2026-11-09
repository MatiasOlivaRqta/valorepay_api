<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerFeesChange;
use ValorePay\Customers\Application\Contracts\CustomerFeesInterface;

final class FakeCustomerFees implements CustomerFeesInterface
{
    /** @var list<array{customerId: string, adminId: string, ipAddress: string, inTransaction: bool}> */
    public array $deactivated = [];

    /** @var list<array{customerId: string, adminId: string, ipAddress: string, inTransaction: bool}> */
    public array $reactivated = [];

    public function __construct(private readonly ?FakeTransactionManager $transactions = null) {}

    public function deactivateFor(CustomerFeesChange $change): void
    {
        $this->deactivated[] = $this->record($change);
    }

    public function reactivateFor(CustomerFeesChange $change): void
    {
        $this->reactivated[] = $this->record($change);
    }

    /** @return array{customerId: string, adminId: string, ipAddress: string, inTransaction: bool} */
    private function record(CustomerFeesChange $change): array
    {
        return [
            'customerId' => $change->customerId,
            'adminId' => $change->adminId,
            'ipAddress' => $change->ipAddress,
            'inTransaction' => $this->transactions?->inTransaction ?? false,
        ];
    }
}
