<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\PasswordTokenGeneratorInterface;

final class FakePasswordTokenGenerator implements PasswordTokenGeneratorInterface
{
    public const TOKEN = 'plain-password-token';

    public const TOKEN_HASH = 'ec9c4007c9699f26f3b104a06a6fa26aed4430d477c80d5f2a9f2b1390c3b77a';

    public function generate(): string
    {
        return self::TOKEN;
    }
}
