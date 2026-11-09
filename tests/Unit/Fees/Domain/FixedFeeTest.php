<?php

declare(strict_types=1);

use ValorePay\Fees\Domain\Fee\Exceptions\InvalidFixedFeeException;
use ValorePay\Fees\Domain\Fee\FixedFee;

it('accepts a fixed amount of zero or more cents', function (int $cents): void {
    expect((new FixedFee($cents))->cents)->toBe($cents);
})->with([
    'zero' => 0,
    'ten pesos' => 1000,
]);

it('rejects a negative fixed amount', function (): void {
    new FixedFee(-1);
})->throws(InvalidFixedFeeException::class);
