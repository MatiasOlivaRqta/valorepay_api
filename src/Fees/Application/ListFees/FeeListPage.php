<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListFees;

final readonly class FeeListPage
{
    /** @param list<FeeListItem> $items */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
        public int $lastPage,
    ) {}
}
