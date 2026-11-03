<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use Illuminate\Contracts\Hashing\Hasher;
use ValorePay\Access\Application\Contracts\PasswordHasherInterface;

final class LaravelPasswordHasher implements PasswordHasherInterface
{
    public function __construct(private readonly Hasher $hasher) {}

    public function hash(string $plainPassword): string
    {
        return $this->hasher->make($plainPassword);
    }

    public function verify(string $plainPassword, string $passwordHash): bool
    {
        return $this->hasher->check($plainPassword, $passwordHash);
    }
}
