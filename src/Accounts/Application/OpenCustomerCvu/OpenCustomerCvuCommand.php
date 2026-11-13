<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\OpenCustomerCvu;

use ValorePay\Accounts\Application\Contracts\NewCvu;

final readonly class OpenCustomerCvuCommand
{
    public function __construct(
        public string $customerId,
        public NewCvu $newCvu,
    ) {}
}
