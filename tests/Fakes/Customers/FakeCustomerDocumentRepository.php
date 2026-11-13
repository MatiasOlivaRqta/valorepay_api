<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\DocumentType;

final class FakeCustomerDocumentRepository implements CustomerDocumentRepositoryInterface
{
    /** @var array<string, string> */
    public array $documents = [];

    public function addIfAbsent(CustomerId $customerId, DocumentType $type, string $doc): void
    {
        $this->documents[$customerId->value.'|'.$type->value] ??= $doc;
    }

    public function find(CustomerId $customerId, DocumentType $type): ?string
    {
        return $this->documents[$customerId->value.'|'.$type->value] ?? null;
    }
}
