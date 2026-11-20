<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

interface CvuBalanceRepositoryInterface
{
    public function lock(CvuId $id): ?Cvu;

    public function lockByNumber(string $number): ?Cvu;

    public function saveBalance(Cvu $cvu): void;
}
