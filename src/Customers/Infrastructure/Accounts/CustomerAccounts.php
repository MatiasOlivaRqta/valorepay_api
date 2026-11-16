<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Accounts;

use Illuminate\Support\Facades\Log;
use ValorePay\Accounts\Application\CloseCustomerCvus\CloseCustomerCvusCommand;
use ValorePay\Accounts\Application\CloseCustomerCvus\CloseCustomerCvusHandler;
use ValorePay\Accounts\Application\Contracts\NewCvu;
use ValorePay\Accounts\Application\DeactivateCustomerCvus\DeactivateCustomerCvusCommand;
use ValorePay\Accounts\Application\DeactivateCustomerCvus\DeactivateCustomerCvusHandler;
use ValorePay\Accounts\Application\OpenActivationCvu\OpenActivationCvuCommand;
use ValorePay\Accounts\Application\OpenActivationCvu\OpenActivationCvuHandler;
use ValorePay\Accounts\Application\ReactivateCustomerCvus\ReactivateCustomerCvusCommand;
use ValorePay\Accounts\Application\ReactivateCustomerCvus\ReactivateCustomerCvusHandler;
use ValorePay\Customers\Application\Contracts\CustomerAccountRequest;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;
use ValorePay\Customers\Application\Contracts\CustomerCvusChange;

final class CustomerAccounts implements CustomerAccountsInterface
{
    public function __construct(
        private readonly OpenActivationCvuHandler $handler,
        private readonly DeactivateCustomerCvusHandler $deactivateHandler,
        private readonly CloseCustomerCvusHandler $closeHandler,
        private readonly ReactivateCustomerCvusHandler $reactivateHandler,
    ) {}

    public function deactivateCvusFor(CustomerCvusChange $change): void
    {
        $this->deactivateHandler->handle(new DeactivateCustomerCvusCommand(
            $change->adminId,
            $change->ipAddress,
            $change->customerId,
        ));
    }

    public function closeCvusFor(CustomerCvusChange $change): void
    {
        $this->closeHandler->handle(new CloseCustomerCvusCommand(
            $change->adminId,
            $change->ipAddress,
            $change->customerId,
        ));
    }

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

    public function reactivateCvusFor(CustomerCvusChange $change): void
    {
        $this->reactivateHandler->handle(new ReactivateCustomerCvusCommand(
            $change->adminId,
            $change->ipAddress,
            $change->customerId,
        ));
    }
}
