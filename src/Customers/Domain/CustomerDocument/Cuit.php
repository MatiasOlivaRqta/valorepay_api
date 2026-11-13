<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\CustomerDocument;

use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Gender;
use ValorePay\Customers\Domain\CustomerDocument\Exceptions\InvalidCuitException;

final readonly class Cuit
{
    private const BUSINESS_PREFIX = '30';

    private const MALE_PREFIX = '20';

    private const FEMALE_PREFIX = '27';

    private const DEFAULT_PREFIX = '23';

    private const WEIGHTS = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    public function __construct(public string $value)
    {
        if (preg_match('/\A\d{11}\z/', $value) !== 1) {
            throw new InvalidCuitException;
        }

        $expected = self::expectedCheckDigit(substr($value, 0, 10));

        if ($expected === 10 || $expected !== (int) $value[10]) {
            throw new InvalidCuitException;
        }
    }

    public static function generate(CustomerType $type, ?Gender $gender): self
    {
        $prefix = match ($type) {
            CustomerType::Business => self::BUSINESS_PREFIX,
            CustomerType::Client => match ($gender) {
                Gender::Male => self::MALE_PREFIX,
                Gender::Female => self::FEMALE_PREFIX,
                Gender::Other, Gender::NotSpecified, null => self::DEFAULT_PREFIX,
            },
        };

        do {
            $digits = $prefix.sprintf('%08d', random_int(0, 99_999_999));
            $checkDigit = self::expectedCheckDigit($digits);
        } while ($checkDigit === 10);

        return new self($digits.$checkDigit);
    }

    private static function expectedCheckDigit(string $digits): int
    {
        $sum = 0;

        foreach (self::WEIGHTS as $index => $weight) {
            $sum += (int) $digits[$index] * $weight;
        }

        $expected = 11 - ($sum % 11);

        return $expected === 11 ? 0 : $expected;
    }
}
