<?php

declare(strict_types=1);

use ValorePay\Accounts\Domain\Cvu\CvuNumber;
use ValorePay\Accounts\Domain\Cvu\Exceptions\InvalidCvuNumberException;

it('accepts a 22-digit CVU', function (): void {
    expect((new CvuNumber('0000123400123456789012'))->value)->toBe('0000123400123456789012');
});

it('rejects any value that is not exactly 22 digits', function (string $cvu): void {
    new CvuNumber($cvu);
})->with([
    'too short' => '000012340012345678901',
    'too long' => '00001234001234567890123',
    'not digits' => '000012340012345678901A',
    'empty' => '',
])->throws(InvalidCvuNumberException::class);
