<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Security;

use ValorePay\Customers\Application\Contracts\RecoveryCodeGeneratorInterface;

final class RandomRecoveryCodeGenerator implements RecoveryCodeGeneratorInterface
{
    private const ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';

    private const SEGMENT_LENGTH = 5;

    public function generate(): string
    {
        return $this->generateSegment().'-'.$this->generateSegment();
    }

    private function generateSegment(): string
    {
        $segment = '';

        for ($index = 0; $index < self::SEGMENT_LENGTH; $index++) {
            $segment .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $segment;
    }
}
