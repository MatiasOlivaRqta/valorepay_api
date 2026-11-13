<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListCustomerCvus;

use ValorePay\Accounts\Domain\Cvu\CvuFilters;

final readonly class ListCustomerCvusCommand
{
    public function __construct(
        public CvuFilters $filters,
        public int $page,
        public int $perPage,
    ) {}
}
