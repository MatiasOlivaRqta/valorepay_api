<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

use ValorePay\Accounts\Domain\Cvu\Exceptions\InvalidCvuNumberException;

final readonly class CvuNumber
{
    public function __construct(public string $value)
    {
        if (preg_match('/\A\d{22}\z/', $value) !== 1) {
            throw new InvalidCvuNumberException;
        }
    }
}
