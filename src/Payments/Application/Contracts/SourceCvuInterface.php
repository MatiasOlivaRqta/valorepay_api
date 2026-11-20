<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

interface SourceCvuInterface
{
    public function find(string $customerId, string $cvuId): SourceCvu;

    public function debit(string $customerId, string $cvuId, int $amountInCents): void;

    public function credit(string $cvuId, int $amountInCents): void;
}
