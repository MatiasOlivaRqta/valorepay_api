<?php

declare(strict_types=1);

use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Exceptions\InvalidAliasException;

it('generates an alias of three Spanish words separated by dots within 6 to 20 characters', function (): void {
    foreach (range(1, 100) as $attempt) {
        $alias = Alias::generate()->value;

        expect($alias)->toMatch('/\A[a-z]{4,6}\.[a-z]{4,6}\.[a-z]{4,6}\z/')
            ->and(strlen($alias))->toBeGreaterThanOrEqual(6)->toBeLessThanOrEqual(20);
    }
});

it('accepts an alias within the BCRA rule', function (): void {
    expect((new Alias('rio.lampara.nube'))->value)->toBe('rio.lampara.nube');
});

it('rejects an alias outside the BCRA rule', function (string $alias): void {
    new Alias($alias);
})->with([
    'too short' => 'abc.d',
    'too long' => 'abcdefghij.abcdefghij',
    'invalid character' => 'rio_lampara',
    'uppercase' => 'Rio.Lampara',
])->throws(InvalidAliasException::class);
