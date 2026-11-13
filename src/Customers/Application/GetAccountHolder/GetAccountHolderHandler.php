<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetAccountHolder;

use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\DocumentType;

final class GetAccountHolderHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerDocumentRepositoryInterface $documents,
    ) {}

    public function handle(GetAccountHolderQuery $query): AccountHolder
    {
        $customer = $this->customers->findById(new CustomerId($query->customerId)) ?? throw new CustomerNotFoundException;

        return new AccountHolder(
            $customer->active() && $customer->deletedAt() === null,
            $customer->profile()->holderName(),
            $this->documents->find($customer->id(), DocumentType::TaxId),
            $customer->profile()->type->personType(),
        );
    }
}
