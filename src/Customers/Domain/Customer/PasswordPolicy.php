<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use ValorePay\Customers\Domain\Customer\Exceptions\InvalidPasswordException;

final class PasswordPolicy
{
    public static function assertValid(string $password): void
    {
        if (mb_strlen($password) < 8 || preg_match('/\p{L}/u', $password) !== 1 || preg_match('/[0-9]/', $password) !== 1) {
            throw new InvalidPasswordException;
        }
    }
}
