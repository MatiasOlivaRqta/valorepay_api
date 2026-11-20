<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuBalanceRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\CvuId;

final class EloquentCvuBalanceRepository implements CvuBalanceRepositoryInterface
{
    public function __construct(private readonly EloquentCvuRepository $cvus) {}

    public function lock(CvuId $id): ?Cvu
    {
        $row = DB::table('cvus')->where('id', $id->value)->lockForUpdate()->first(['customer_id']);

        return $row === null ? null : $this->cvus->findForCustomer($row->customer_id, $id);
    }

    public function lockByNumber(string $number): ?Cvu
    {
        $row = DB::table('cvus')->where('cvu', $number)->lockForUpdate()->first(['id', 'customer_id']);

        return $row === null ? null : $this->cvus->findForCustomer($row->customer_id, new CvuId($row->id));
    }

    public function saveBalance(Cvu $cvu): void
    {
        DB::table('cvus')->where('id', $cvu->id()->value)->update([
            'balance' => $cvu->balanceInCents(),
            'updated_at' => now(),
        ]);
    }
}
