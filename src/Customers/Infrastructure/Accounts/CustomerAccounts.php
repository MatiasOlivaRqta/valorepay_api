<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Accounts;

use Illuminate\Support\Facades\Log;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\OpenActivationCvu\OpenActivationCvuCommand;
use ValorePay\Accounts\Application\OpenActivationCvu\OpenActivationCvuHandler;
use ValorePay\Customers\Application\Contracts\CustomerAccountRequest;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;

final class CustomerAccounts implements CustomerAccountsInterface
{
    public function __construct(
        private readonly OpenActivationCvuHandler $handler,
    ) {}

    public function openFor(CustomerAccountRequest $request): void
    {
        if ($request->cuit === null) {
            Log::warning('Customer CVU not opened: missing tax ID', ['customer_id' => $request->customerId]);

            return;
        }

        try {
            $this->handler->handle(new OpenActivationCvuCommand(
                $request->customerId,
                new NewCvu($request->ownerName, $request->cuit, $request->personType),
            ));
        } catch (\Throwable $exception) {
            Log::error('Customer CVU not opened', [
                'customer_id' => $request->customerId,
                'exception' => $exception::class,
            ]);
        }
    }
}
