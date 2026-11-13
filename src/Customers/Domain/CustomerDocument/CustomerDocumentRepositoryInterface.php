<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\CustomerDocument;

use ValorePay\Customers\Domain\Customer\CustomerId;

interface CustomerDocumentRepositoryInterface
{
    public function addIfAbsent(CustomerId $customerId, DocumentType $type, string $doc): void;

    public function find(CustomerId $customerId, DocumentType $type): ?string;
}
