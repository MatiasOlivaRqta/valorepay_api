<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Fees\Application\Contracts\TwoFactorConfirmationInterface;

final class FakeTwoFactorConfirmation implements TwoFactorConfirmationInterface
{
    /** @var list<array{adminId: string, code: string}> */
    public array $confirmed = [];

    public function __construct(private readonly string $validCode = '123456') {}

    public function confirm(string $adminId, string $code): void
    {
        if ($code !== $this->validCode) {
            throw new InvalidTwoFactorCodeException;
        }

        $this->confirmed[] = ['adminId' => $adminId, 'code' => $code];
    }
}
