<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Accounts;

use ValorePay\Accounts\Application\FindCustomersWithFailedCvu\FindCustomersWithFailedCvuHandler;
use ValorePay\Customers\Application\Contracts\CustomerCvuStatusInterface;

final class CustomerCvuStatus implements CustomerCvuStatusInterface
{
    public function __construct(private readonly FindCustomersWithFailedCvuHandler $handler) {}

    public function failedAmong(array $customerIds): array
    {
        return $this->handler->handle($customerIds);
    }
}
