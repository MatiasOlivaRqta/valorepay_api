<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListFees;

use ValorePay\Fees\Domain\Fee\Fee;

final readonly class FeeListItem
{
    public function __construct(public Fee $fee, public ?string $customerEmail, public ?bool $customerActive, public ?string $cvu = null) {}
}
