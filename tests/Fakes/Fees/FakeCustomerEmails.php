<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Application\Contracts\CustomerEmailsInterface;

final class FakeCustomerEmails implements CustomerEmailsInterface
{
    /** @var list<list<string>> */
    public array $requests = [];

    /** @param array<string, string> $emails */
    public function __construct(private readonly array $emails = []) {}

    public function emailsByIds(array $customerIds): array
    {
        $this->requests[] = $customerIds;

        return array_intersect_key($this->emails, array_flip($customerIds));
    }
}
