<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Accounts;

use Illuminate\Support\Facades\Log;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuCommand;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Customers\Application\Contracts\CustomerAccountRequest;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;

final class CustomerAccounts implements CustomerAccountsInterface
{
    public function __construct(
        private readonly OpenCustomerCvuHandler $handler,
    ) {}

    public function openFor(CustomerAccountRequest $request): void
    {
        if ($request->cuit === null) {
            Log::warning('Customer CVU not opened: missing tax ID', ['customer_id' => $request->customerId]);

            return;
        }

        try {
            $this->handler->handle(new OpenCustomerCvuCommand(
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
