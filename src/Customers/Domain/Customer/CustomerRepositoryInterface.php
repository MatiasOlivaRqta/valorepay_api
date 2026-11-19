<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

interface CustomerRepositoryInterface
{
    public function nextId(): CustomerId;

    public function save(Customer $customer): void;

    public function findById(CustomerId $id): ?Customer;

    public function findByEmail(string $email): ?Customer;

    public function isActive(CustomerId $id): bool;

    public function findByIdForUpdate(CustomerId $id): ?Customer;

    public function findByPasswordTokenForUpdate(string $tokenHash): ?Customer;

    public function findByEmailConfirmationTokenForUpdate(string $tokenHash): ?Customer;

    public function findByEmailForUpdate(string $email): ?Customer;

    public function paginate(int $page, int $perPage, CustomerFilters $filters): CustomerPage;

    /**
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    public function emailsByIds(array $ids): array;

    /**
     * @param  list<string>  $ids
     * @return list<string>
     */
    public function activeIdsAmong(array $ids): array;
}
