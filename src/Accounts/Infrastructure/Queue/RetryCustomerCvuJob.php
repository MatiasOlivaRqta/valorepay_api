<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Queue;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\RetryCustomerCvu\RetryCustomerCvuCommand;
use ValorePay\Accounts\Application\RetryCustomerCvu\RetryCustomerCvuHandler;

final class RetryCustomerCvuJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 120, 180, 300];

    public function __construct(
        public readonly string $customerId,
        public readonly NewCvu $newCvu,
    ) {}

    public function handle(RetryCustomerCvuHandler $handler): void
    {
        $handler->handle(new RetryCustomerCvuCommand($this->customerId, $this->newCvu));
    }

    public function failed(Throwable $exception): void
    {
        app(RetryCustomerCvuHandler::class)->fail($this->customerId);

        Log::error('Customer CVU creation failed after retries.', [
            'customer_id' => $this->customerId,
            'exception' => $exception::class,
        ]);
    }
}
