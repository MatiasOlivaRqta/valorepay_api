<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

final readonly class BankAccount
{
    public function __construct(public string $cvu, public ?string $alias, public string $cuit) {}
}
