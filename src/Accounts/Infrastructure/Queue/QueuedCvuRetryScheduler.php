<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Queue;

use ValorePay\Accounts\Application\Contracts\CvuRetrySchedulerInterface;
use ValorePay\Accounts\Application\Contracts\NewCvu;

final class QueuedCvuRetryScheduler implements CvuRetrySchedulerInterface
{
    public function schedule(string $customerId, NewCvu $newCvu): void
    {
        RetryCustomerCvuJob::dispatch($customerId, $newCvu)->delay(30);
    }
}
