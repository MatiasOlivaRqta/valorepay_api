<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

final readonly class CvuPage
{
    /** @param list<Cvu> $cvus */
    public function __construct(
        public array $cvus,
        public int $page,
        public int $perPage,
        public int $total,
        public int $lastPage,
    ) {}
}
