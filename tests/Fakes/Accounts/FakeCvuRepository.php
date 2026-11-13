<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Domain\Cvu\Cvu;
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
}
