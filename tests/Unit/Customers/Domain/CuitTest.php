<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Gender;
use ValorePay\Customers\Domain\CustomerDocument\Cuit;
use ValorePay\Customers\Domain\CustomerDocument\Exceptions\InvalidCuitException;

it('accepts a CUIT with a valid check digit', function (string $cuit): void {
    expect((new Cuit($cuit))->value)->toBe($cuit);
})->with([
    'individual' => '20123456786',
    'business' => '30500010912',
    'check digit 11 becomes 0' => '20000200000',
]);

it('rejects a CUIT with a wrong check digit or not 11 digits', function (string $cuit): void {
    new Cuit($cuit);
})->with([
    'wrong check digit' => '20123456787',
    'check digit 10 is impossible' => '20000000010',
    'too short' => '2012345678',
    'too long' => '201234567860',
    'not digits' => '20-12345678-6',
])->throws(InvalidCuitException::class);

it('generates a valid CUIT with prefix by type and gender', function (CustomerType $type, ?Gender $gender, string $prefix): void {
    foreach (range(1, 50) as $attempt) {
        $cuit = Cuit::generate($type, $gender);

        expect($cuit->value)->toStartWith($prefix)->toHaveLength(11);
    }
})->with([
    'business' => [CustomerType::Business, null, '30'],
    'male' => [CustomerType::Client, Gender::Male, '20'],
    'female' => [CustomerType::Client, Gender::Female, '27'],
    'other' => [CustomerType::Client, Gender::Other, '23'],
    'not specified' => [CustomerType::Client, Gender::NotSpecified, '23'],
]);
