<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListCustomerFees;

use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeeType;

final readonly class ListCustomerFeesCommand
{
    public function __construct(
        public string $customerId,
        public int $page,
        public int $perPage,
        public ?FeeType $type = null,
        public ?FeeMethod $method = null,
        public ?bool $active = null,
        public ?string $cvuId = null,
    ) {}
}
