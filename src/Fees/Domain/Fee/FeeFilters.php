<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

final readonly class FeeFilters
{
    public function __construct(
        public ?string $customerId = null,
        public ?FeeType $type = null,
        public ?FeeMethod $method = null,
        public ?bool $active = null,
        public ?string $cvuId = null,
        public bool $includeDefaults = false,
    ) {}
}
