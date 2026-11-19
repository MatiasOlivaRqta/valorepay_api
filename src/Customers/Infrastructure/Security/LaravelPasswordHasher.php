<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Security;

use Illuminate\Support\Facades\Hash;
use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;

final class LaravelPasswordHasher implements PasswordHasherInterface
{
    public function hash(string $password): string
    {
        return Hash::make($password);
    }

    public function verify(string $password, string $passwordHash): bool
    {
        return Hash::check($password, $passwordHash);
    }
}
