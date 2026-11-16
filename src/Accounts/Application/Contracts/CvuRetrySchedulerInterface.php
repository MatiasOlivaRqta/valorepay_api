<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

interface CvuRetrySchedulerInterface
{
    public function schedule(string $customerId, NewCvu $newCvu): void;
}
