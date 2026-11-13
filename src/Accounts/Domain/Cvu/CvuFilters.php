<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

final readonly class CvuFilters
{
    public function __construct(
        public string $customerId,
        public ?string $search = null,
        public ?bool $active = null,
    ) {}
}
