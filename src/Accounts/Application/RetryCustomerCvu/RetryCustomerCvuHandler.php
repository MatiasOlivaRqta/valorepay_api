<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\RetryCustomerCvu;

use DateTimeImmutable;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuCommand;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;

final class RetryCustomerCvuHandler
{
    public function __construct(
        private readonly OpenCustomerCvuHandler $openCvu,
        private readonly PendingCvuRepositoryInterface $pendingCvus,
    ) {}

    public function handle(RetryCustomerCvuCommand $command): void
    {
        try {
            $this->openCvu->handle(new OpenCustomerCvuCommand($command->customerId, $command->newCvu));
        } catch (BankRejectedException|BankUnavailableException $exception) {
            $pending = $this->pendingCvus->findByCustomer($command->customerId);

            if ($pending !== null) {
                $this->pendingCvus->save($pending->recordFailedAttempt(new DateTimeImmutable));
            }

            throw $exception;
        }

        $this->pendingCvus->deleteForCustomer($command->customerId);
    }

    public function fail(string $customerId): void
    {
        $pending = $this->pendingCvus->findByCustomer($customerId);

        if ($pending !== null) {
            $this->pendingCvus->save($pending->markFailed());
        }
    }
}
