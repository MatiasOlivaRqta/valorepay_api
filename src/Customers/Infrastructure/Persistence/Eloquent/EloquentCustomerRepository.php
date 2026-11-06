<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerDeletedFilter;
use ValorePay\Customers\Domain\Customer\CustomerFilters;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerPage;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function paginate(int $page, int $perPage, CustomerFilters $filters): CustomerPage
    {
        $customers = $this->filteredQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'first_name', 'last_name', 'email', 'active', 'transfer', 'deleted_at'], 'page', $page);

        return new CustomerPage(
            array_values($customers->getCollection()->map(
                static fn (CustomerModel $model): Customer => new Customer(
                    new CustomerId($model->id),
                    $model->first_name,
                    $model->last_name,
                    $model->email,
                    $model->active,
                    $model->transfer,
                    $model->deleted_at?->toDateTimeImmutable(),
                ),
            )->all()),
            $customers->total(),
            $customers->currentPage(),
            $customers->perPage(),
            $customers->lastPage(),
        );
    }

    /** @return Builder<CustomerModel> */
    private function filteredQuery(CustomerFilters $filters): Builder
    {
        $query = match ($filters->deleted) {
            CustomerDeletedFilter::Only => CustomerModel::onlyTrashed(),
            CustomerDeletedFilter::With => CustomerModel::withTrashed(),
            CustomerDeletedFilter::Without => CustomerModel::query(),
        };

        $search = $filters->search;

        if ($search !== null) {
            $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->whereRaw("((first_name || ' ' || last_name) ILIKE ? OR email ILIKE ?)", [$pattern, $pattern]);
        }

        if ($filters->transfer !== null) {
            $query->where('transfer', $filters->transfer);
        }

        return $query;
    }
}
