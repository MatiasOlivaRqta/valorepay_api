<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Application\Contracts\CvuRetrySchedulerInterface;
use ValorePay\Accounts\Application\Contracts\NewCvu;

final class FakeCvuRetryScheduler implements CvuRetrySchedulerInterface
{
    /** @var list<array{customerId: string, newCvu: NewCvu}> */
    public array $scheduled = [];

    public function schedule(string $customerId, NewCvu $newCvu): void
    {
        $this->scheduled[] = ['customerId' => $customerId, 'newCvu' => $newCvu];
    }
}
