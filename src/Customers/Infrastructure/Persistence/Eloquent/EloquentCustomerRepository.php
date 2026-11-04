<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerPage;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function paginate(int $page, int $perPage): CustomerPage
    {
        $customers = CustomerModel::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'first_name', 'last_name', 'email', 'active'], 'page', $page);

        return new CustomerPage(
            array_values($customers->getCollection()->map(
                static fn (CustomerModel $model): Customer => new Customer(
                    new CustomerId($model->id),
                    $model->first_name,
                    $model->last_name,
                    $model->email,
                    $model->active,
                ),
            )->all()),
            $customers->total(),
            $customers->currentPage(),
            $customers->perPage(),
            $customers->lastPage(),
        );
    }
}
