<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\RequestPasswordLink;

use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\PasswordLink\PasswordLink;
use ValorePay\Customers\Application\PasswordLink\PasswordLinkSender;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class RequestPasswordLinkHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly PasswordLinkSender $linkSender,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    public function handle(RequestPasswordLinkCommand $command): void
    {
        $link = $this->transactions->run(fn (): ?PasswordLink => $this->issue($command));

        if ($link !== null) {
            $this->linkSender->send($link);
        }
    }

    private function issue(RequestPasswordLinkCommand $command): ?PasswordLink
    {
        $customer = $this->customers->findByEmailForUpdate($command->email);

        if ($customer === null || ! $customer->canReceivePasswordLink()) {
            return null;
        }

        $link = $this->linkSender->issue($customer, $command->now);
        $this->customers->save($link->customer);

        return $link;
    }
}
