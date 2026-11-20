<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Bank\BankSimulator;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use ValorePay\Payments\Application\Contracts\OutgoingTransfer;
use ValorePay\Payments\Application\Exceptions\BankUnavailableException;
use ValorePay\Payments\Application\Exceptions\TransferRejectedException;
use ValorePay\Payments\Application\Exceptions\TransferTimedOutException;

final class BankSimulatorTransferClient
{
    private const REQUEST_TIMEOUT_SECONDS = 10;

    /** @param  array<string, string>  $apiKeys */
    public function __construct(private readonly string $baseUrl, private readonly array $apiKeys) {}

    public function findAccount(string $provider, string $destination): Response
    {
        $kind = preg_match('/\A[0-9]{22}\z/', $destination) === 1 ? 'cvu' : 'alias';

        try {
            return $this->request($provider)->get($this->bankUrl($provider).'/accounts/'.$kind.'/'.rawurlencode($destination));
        } catch (ConnectionException $exception) {
            throw new BankUnavailableException(previous: $exception);
        }
    }

    public function send(OutgoingTransfer $transfer): Response
    {
        try {
            return $this->request($transfer->provider)->withHeaders(['Idempotency-Key' => $transfer->id])
                ->post($this->bankUrl($transfer->provider).'/transfers', [
                    'originCvu' => $transfer->originCvu,
                    'destinationCvu' => $transfer->destination->cvu,
                    'destinationCuit' => $transfer->destination->cuit,
                    'amount' => $transfer->amountInCents,
                    'concept' => 'VAR',
                ]);
        } catch (ConnectionException $exception) {
            if (str_contains($exception->getMessage(), 'cURL error 7:')
                || stripos($exception->getMessage(), 'connection refused') !== false) {
                throw new TransferRejectedException(previous: $exception);
            }

            throw new TransferTimedOutException(previous: $exception);
        }
    }

    private function request(string $provider): PendingRequest
    {
        if (! in_array($provider, ['A', 'B'], true) || ! isset($this->apiKeys[$provider])) {
            throw new BankUnavailableException;
        }

        return Http::acceptJson()->withHeaders(['X-Api-Key' => $this->apiKeys[$provider]])
            ->timeout(self::REQUEST_TIMEOUT_SECONDS)->connectTimeout(self::REQUEST_TIMEOUT_SECONDS);
    }

    private function bankUrl(string $provider): string
    {
        return rtrim($this->baseUrl, '/').'/api/v1/banks/'.strtolower($provider);
    }
}
