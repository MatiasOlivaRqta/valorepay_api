<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\FindCvuNumbers;

final readonly class FindCvuNumbersCommand
{
    /** @param list<string> $cvuIds */
    public function __construct(public array $cvuIds) {}
}
