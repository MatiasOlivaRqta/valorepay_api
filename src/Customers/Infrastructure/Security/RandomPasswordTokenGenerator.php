<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Security;

use ValorePay\Customers\Application\Contracts\PasswordTokenGeneratorInterface;

final class RandomPasswordTokenGenerator implements PasswordTokenGeneratorInterface
{
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }
}
