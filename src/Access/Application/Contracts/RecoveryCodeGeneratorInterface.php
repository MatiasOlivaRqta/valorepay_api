<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

interface RecoveryCodeGeneratorInterface
{
    public function generate(): string;
}
