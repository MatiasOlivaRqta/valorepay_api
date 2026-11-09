<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Customers;

use ValorePay\Customers\Application\GetCustomerEmails\GetCustomerEmailsHandler;
use ValorePay\Customers\Application\GetCustomerEmails\GetCustomerEmailsQuery;
use ValorePay\Fees\Application\Contracts\CustomerEmailsInterface;

final class CustomerEmails implements CustomerEmailsInterface
{
    public function __construct(private readonly GetCustomerEmailsHandler $handler) {}

    /**
     * @param  list<string>  $customerIds
     * @return array<string, string>
     */
    public function emailsByIds(array $customerIds): array
    {
        return $this->handler->handle(new GetCustomerEmailsQuery($customerIds));
    }
}
