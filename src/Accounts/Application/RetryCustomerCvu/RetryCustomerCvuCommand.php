<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\RetryCustomerCvu;

use ValorePay\Accounts\Application\Contracts\NewCvu;

final readonly class RetryCustomerCvuCommand
{
    public function __construct(
        public string $customerId,
        public NewCvu $newCvu,
    ) {}
}
