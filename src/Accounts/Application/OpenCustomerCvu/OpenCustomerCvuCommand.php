<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\OpenCustomerCvu;

use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Domain\Cvu\Alias;

final readonly class OpenCustomerCvuCommand
{
    public function __construct(
        public string $customerId,
        public NewCvu $newCvu,
        public ?Alias $alias = null,
        public bool $onlyFirst = true,
        public bool $toleratesLookupRejection = false,
    ) {}
}
