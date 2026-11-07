<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerFilters;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerPage;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class FakeCustomerRepository implements CustomerRepositoryInterface
{
    public const NEXT_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

    /** @var list<Customer> */
    public array $saved = [];

    public function nextId(): CustomerId
    {
        return new CustomerId(self::NEXT_ID);
    }

    public function save(Customer $customer): void
    {
        foreach ($this->saved as $index => $savedCustomer) {
            if ($savedCustomer->id()->value === $customer->id()->value) {
                $this->saved[$index] = $customer;

                return;
            }
        }

        $this->saved[] = $customer;
    }

    public function findById(CustomerId $id): ?Customer
    {
        foreach ($this->saved as $customer) {
            if ($customer->id()->value === $id->value) {
                return $customer;
            }
        }

        return null;
    }

    /** @var list<array{id: string, inTransaction: bool}> */
    public array $lockedLoads = [];

    public ?FakeTransactionManager $transactions = null;

    public function findByIdForUpdate(CustomerId $id): ?Customer
    {
        $this->lockedLoads[] = ['id' => $id->value, 'inTransaction' => $this->transactions?->inTransaction ?? false];

        return $this->findById($id);
    }

    public function paginate(int $page, int $perPage, CustomerFilters $filters): CustomerPage
    {
        return new CustomerPage($this->saved, count($this->saved), $page, $perPage, 1);
    }
}
