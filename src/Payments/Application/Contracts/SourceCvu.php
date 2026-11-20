<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\Contracts;

final readonly class SourceCvu
{
    public function __construct(public string $id, public string $number, public string $provider) {}
}
