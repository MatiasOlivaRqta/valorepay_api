<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

final readonly class FeeId
{
    public function __construct(public string $value) {}
}
