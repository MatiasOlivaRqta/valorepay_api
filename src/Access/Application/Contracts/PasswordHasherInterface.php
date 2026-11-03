<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

interface PasswordHasherInterface
{
    public function hash(string $plainPassword): string;

    public function verify(string $plainPassword, string $passwordHash): bool;
}
