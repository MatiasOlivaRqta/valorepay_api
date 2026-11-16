<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\OpenActivationCvu;

use DateTimeImmutable;
use ValorePay\Accounts\Application\Contracts\CvuRetrySchedulerInterface;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuCommand;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvu;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;

final class OpenActivationCvuHandler
{
    public function __construct(
        private readonly OpenCustomerCvuHandler $openCvu,
        private readonly PendingCvuRepositoryInterface $pendingCvus,
        private readonly CvuRetrySchedulerInterface $scheduler,
    ) {}

    public function handle(OpenActivationCvuCommand $command): void
    {
        try {
            $this->openCvu->handle(new OpenCustomerCvuCommand(
                $command->customerId,
                $command->newCvu,
                toleratesLookupRejection: true,
            ));
        } catch (BankRejectedException|BankUnavailableException) {
            $this->pendingCvus->save(PendingCvu::register($command->customerId, new DateTimeImmutable));
            $this->scheduler->schedule($command->customerId, $command->newCvu);
        }
    }
}
