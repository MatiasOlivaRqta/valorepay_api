<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\DocumentType;

final class EloquentCustomerDocumentRepository implements CustomerDocumentRepositoryInterface
{
    public function find(CustomerId $customerId, DocumentType $type): ?string
    {
        return DB::table('customer_docs')
            ->where('customer_id', $customerId->value)
            ->where('type', $type->value)
            ->value('doc');
    }

    public function addIfAbsent(CustomerId $customerId, DocumentType $type, string $doc): void
    {
        $now = now();

        DB::table('customer_docs')->insertOrIgnore([
            'id' => (string) Str::uuid(),
            'customer_id' => $customerId->value,
            'type' => $type->value,
            'doc' => $doc,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
