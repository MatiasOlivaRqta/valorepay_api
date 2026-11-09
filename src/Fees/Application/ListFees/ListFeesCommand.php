<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListFees;

use ValorePay\Fees\Domain\Fee\FeeFilters;

final readonly class ListFeesCommand
{
    public function __construct(
        public int $page,
        public int $perPage,
        public FeeFilters $filters,
    ) {}
}
