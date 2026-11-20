<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\DebitCvu;

final readonly class DebitCvuCommand
{
    public function __construct(public string $customerId, public string $cvuId, public int $amountInCents) {}
}
