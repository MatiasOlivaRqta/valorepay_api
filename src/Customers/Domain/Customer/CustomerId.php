<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

final readonly class CustomerId
{
    public function __construct(public string $value)
    {
        if (preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i', $value) !== 1) {
            throw new \InvalidArgumentException('Invalid customer UUID.');
        }
    }
}
