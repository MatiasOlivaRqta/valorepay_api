<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\IdentityVerification\Didit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\VerificationSession;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;

final class DiditGateway implements IdentityVerificationGatewayInterface
{
    public function __construct(
        private readonly DiditClient $client,
        private readonly DiditMapper $mapper,
    ) {}

    public function createSession(CustomerId $customerId, CustomerType $type): VerificationSession
    {
        $workflowId = $this->workflowId($type);

        if (empty($workflowId) || empty(config('identity_verification.didit.api_key'))) {
            throw new IdentityVerificationUnavailableException;
        }

        try {
            return $this->mapper->verificationSession($this->client->createSession(
                $workflowId,
                $customerId->value,
            ));
        } catch (ConnectionException|RequestException|IdentityVerificationUnavailableException $exception) {
            $context = ['customer_id' => $customerId->value];

            if ($exception instanceof RequestException) {
                $context['http_status'] = $exception->response->status();
            }

            Log::error('Didit session creation failed.', $context);

            throw new IdentityVerificationUnavailableException(previous: $exception);
        }
    }

    private function workflowId(CustomerType $type): ?string
    {
        return match ($type) {
            CustomerType::Client => config('identity_verification.didit.kyc_workflow_id'),
            CustomerType::Business => config('identity_verification.didit.kyb_workflow_id'),
        };
    }
}
