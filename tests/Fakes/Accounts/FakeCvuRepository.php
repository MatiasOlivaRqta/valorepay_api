<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Domain\Cvu\Cvu;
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

    public function existsForCustomer(string $customerId): bool
    {
        foreach ($this->cvus as $cvu) {
            if ($cvu->customerId() === $customerId) {
                return true;
            }
        }

        return false;
    }

    public function paginateForCustomer(string $customerId, int $page, int $perPage): CvuPage
    {
        $cvus = array_values(array_filter($this->cvus, fn (Cvu $cvu): bool => $cvu->customerId() === $customerId));

        return new CvuPage(
            array_slice($cvus, ($page - 1) * $perPage, $perPage),
            $page,
            $perPage,
            count($cvus),
            max(1, (int) ceil(count($cvus) / $perPage)),
        );
    }
}
