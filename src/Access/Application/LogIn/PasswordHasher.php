<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogIn;

interface PasswordHasher
{
    public function hash(string $plainPassword): string;

    public function verify(string $plainPassword, string $passwordHash): bool;
}
