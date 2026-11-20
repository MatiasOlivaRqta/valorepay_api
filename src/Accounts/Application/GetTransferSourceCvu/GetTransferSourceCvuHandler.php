<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\GetTransferSourceCvu;

use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class GetTransferSourceCvuHandler
{
    public function __construct(private readonly CvuRepositoryInterface $cvus) {}

    public function handle(string $customerId, string $cvuId): TransferSourceCvu
    {
        $cvu = $this->cvus->findForCustomer($customerId, new CvuId($cvuId)) ?? throw new CvuNotFoundException;

        if (! $cvu->isActive() || $cvu->isClosed()) {
            throw new CvuNotFoundException;
        }

        return new TransferSourceCvu($cvuId, $cvu->number()->value, $cvu->provider()->value);
    }
}
