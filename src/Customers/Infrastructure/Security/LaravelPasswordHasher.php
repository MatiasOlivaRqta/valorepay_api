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
}
