<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmEmail;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\Customer\Exceptions\EmailConfirmationTokenExpiredException;

final class ConfirmEmailHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    public function handle(ConfirmEmailCommand $command): void
    {
        $this->transactions->run(function () use ($command): void {
            $before = $this->customers->findByEmailConfirmationTokenForUpdate(hash('sha256', $command->token));

            if ($before === null) {
                throw new InvalidEmailConfirmationTokenException;
            }

            try {
                $after = $before->confirmEmail($command->now);
            } catch (EmailConfirmationTokenExpiredException) {
                throw new InvalidEmailConfirmationTokenException;
            }

            $this->customers->save($after);
            $this->audit->recordCustomerEmailConfirmed(new CustomerChange($before, $after), $command->ipAddress);
        });
    }
}
