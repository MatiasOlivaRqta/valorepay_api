<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\SendTransfer;

use ValorePay\Payments\Application\Contracts\LedgerInterface;
use ValorePay\Payments\Application\Contracts\SourceCvuInterface;
use ValorePay\Payments\Application\Contracts\TransferBankGatewayInterface;
use ValorePay\Payments\Application\Contracts\TwoFactorConfirmationInterface;

final readonly class SendTransferServices
{
    public function __construct(
        public SourceCvuInterface $cvus,
        public LedgerInterface $ledger,
        public TransferBankGatewayInterface $bank,
        public TwoFactorConfirmationInterface $twoFactor,
    ) {}
}
