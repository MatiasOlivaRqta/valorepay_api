<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

final readonly class FeePage
{
    /** @param list<Fee> $fees */
    public function __construct(
        public array $fees,
        public int $page,
        public int $perPage,
        public int $total,
        public int $lastPage,
    ) {}
}
