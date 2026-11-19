<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface PasswordHasherInterface
{
    public function hash(string $password): string;

    public function verify(string $password, string $passwordHash): bool;
}
