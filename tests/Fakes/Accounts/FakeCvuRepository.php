<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuFilters;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuPage;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class FakeCvuRepository implements CvuRepositoryInterface
{
    /** @var array<string, Cvu> */
    public array $cvus = [];

    public function save(Cvu $cvu): void
    {
        $this->cvus[$cvu->id()->value] = $cvu;
    }

    public function findForCustomer(string $customerId, CvuId $id): ?Cvu
    {
        $cvu = $this->cvus[$id->value] ?? null;

        return $cvu?->customerId() === $customerId ? $cvu : null;
    }

    public function existsForCustomer(string $customerId): bool
    {
        foreach ($this->cvus as $cvu) {
            if ($cvu->customerId() === $customerId) {
                return true;
            }
        }

        return false;
    }

    public function findDeactivatedWithCustomer(string $customerId): array
    {
        return array_values(array_filter($this->cvus, fn (Cvu $cvu): bool => $cvu->customerId() === $customerId && $cvu->isDeactivatedWithCustomer()));
    }

    public function findOpenForCustomer(string $customerId): array
    {
        return array_values(array_filter($this->cvus, fn (Cvu $cvu): bool => $cvu->customerId() === $customerId && ! $cvu->isClosed()));
    }

    public function numbersByIds(array $ids): array
    {
        $numbers = [];
        foreach ($ids as $id) {
            if (isset($this->cvus[$id])) {
                $numbers[$id] = $this->cvus[$id]->number()->value;
            }
        }

        return $numbers;
    }

    public function paginateForCustomer(CvuFilters $filters, int $page, int $perPage): CvuPage
    {
        $cvus = array_values(array_filter($this->cvus, fn (Cvu $cvu): bool => $cvu->customerId() === $filters->customerId
            && ($filters->search === null || stripos($cvu->number()->value, $filters->search) !== false || stripos($cvu->alias()->value ?? '', $filters->search) !== false)
            && ($filters->active === null || $cvu->isActive() === $filters->active)));

        return new CvuPage(
            array_slice($cvus, ($page - 1) * $perPage, $perPage),
            $page,
            $perPage,
            count($cvus),
            max(1, (int) ceil(count($cvus) / $perPage)),
        );
    }
}
