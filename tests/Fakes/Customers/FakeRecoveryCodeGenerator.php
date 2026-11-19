<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use LogicException;
use ValorePay\Customers\Application\Contracts\RecoveryCodeGeneratorInterface;

final class FakeRecoveryCodeGenerator implements RecoveryCodeGeneratorInterface
{
    /** @param list<string> $codes */
    public function __construct(private array $codes) {}

    public function generate(): string
    {
        return array_shift($this->codes) ?? throw new LogicException('No more fake recovery codes.');
    }
}
