<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

final readonly class CustomerAccountHolder
{
    public function __construct(
        public bool $active,
        public ?NewCvu $newCvu,
    ) {}
}
