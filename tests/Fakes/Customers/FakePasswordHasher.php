<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;

final class FakePasswordHasher implements PasswordHasherInterface
{
    /** @var list<string> */
    public array $hashed = [];

    public function hash(string $password): string
    {
        $this->hashed[] = $password;

        return 'hashed:'.$password;
    }

    public function verify(string $password, string $passwordHash): bool
    {
        return $passwordHash === 'hashed:'.$password;
    }
}
