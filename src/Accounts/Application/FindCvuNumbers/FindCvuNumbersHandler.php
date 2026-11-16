<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\FindCvuNumbers;

use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class FindCvuNumbersHandler
{
    public function __construct(private readonly CvuRepositoryInterface $cvus) {}

    /** @return array<string, string> */
    public function handle(FindCvuNumbersCommand $command): array
    {
        return $this->cvus->numbersByIds($command->cvuIds);
    }
}
