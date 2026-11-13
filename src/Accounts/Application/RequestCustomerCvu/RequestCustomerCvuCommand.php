<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\RequestCustomerCvu;

final readonly class RequestCustomerCvuCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public ?string $alias = null,
    ) {}
}
