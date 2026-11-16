<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\OpenActivationCvu;

use ValorePay\Accounts\Application\Contracts\NewCvu;

final readonly class OpenActivationCvuCommand
{
    public function __construct(
        public string $customerId,
        public NewCvu $newCvu,
    ) {}
}
