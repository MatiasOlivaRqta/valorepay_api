<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Customers;

use ValorePay\Accounts\Application\Contracts\CustomerAccountHolder;
use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\GetAccountHolder\GetAccountHolderHandler;
use ValorePay\Customers\Application\GetAccountHolder\GetAccountHolderQuery;
use ValorePay\Customers\Application\GetCustomer\GetCustomerCommand;
use ValorePay\Customers\Application\GetCustomer\GetCustomerHandler;

final class CustomerDirectory implements CustomerDirectoryInterface
{
    public function __construct(
        private readonly GetCustomerHandler $handler,
        private readonly GetAccountHolderHandler $accountHolders,
    ) {}

    public function accountHolder(string $customerId): ?CustomerAccountHolder
    {
        try {
            $holder = $this->accountHolders->handle(new GetAccountHolderQuery($customerId));
        } catch (CustomerNotFoundException) {
            return null;
        }

        return new CustomerAccountHolder(
            $holder->active,
            $holder->cuit === null ? null : new NewCvu($holder->ownerName, $holder->cuit, $holder->personType),
        );
    }

    public function isDeactivated(string $customerId): bool
    {
        return $this->handler->handle(new GetCustomerCommand($customerId))->deletedAt() !== null;
    }

    public function exists(string $customerId): bool
    {
        try {
            $this->handler->handle(new GetCustomerCommand($customerId));
        } catch (CustomerNotFoundException) {
            return false;
        }

        return true;
    }
}
