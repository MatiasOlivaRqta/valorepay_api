<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListCustomerCvus;

use ValorePay\Accounts\Domain\Cvu\CvuPage;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvu;

final readonly class CustomerCvus
{
    public function __construct(
        public CvuPage $page,
        public ?PendingCvu $pendingCvu,
    ) {}
}
