<?php

declare(strict_types=1);

use ValorePay\Fees\Domain\Fee\Exceptions\InvalidFeePercentageException;
use ValorePay\Fees\Domain\Fee\FeePercentage;

it('accepts a percentage between 0% and 100% in basis points', function (int $basisPoints): void {
    expect((new FeePercentage($basisPoints))->basisPoints)->toBe($basisPoints);
})->with([
    '0%' => 0,
    '1.50%' => 150,
    '100%' => 10000,
]);

it('rejects a percentage outside 0% and 100%', function (int $basisPoints): void {
    new FeePercentage($basisPoints);
})->with([
    'negative' => -1,
    'above 100%' => 10001,
])->throws(InvalidFeePercentageException::class);
