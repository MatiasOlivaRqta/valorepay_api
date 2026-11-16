<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

interface CvuRepositoryInterface
{
    public function save(Cvu $cvu): void;

    public function findForCustomer(string $customerId, CvuId $id): ?Cvu;

    /** @return list<Cvu> */
    public function findOpenForCustomer(string $customerId): array;

    /** @return list<Cvu> */
    public function findDeactivatedWithCustomer(string $customerId): array;

    public function existsForCustomer(string $customerId): bool;

    /**
     * @param  list<string>  $cvuIds
     * @return array<string, string>
     */
    public function numbersByIds(array $cvuIds): array;

    public function paginateForCustomer(CvuFilters $filters, int $page, int $perPage): CvuPage;
}
