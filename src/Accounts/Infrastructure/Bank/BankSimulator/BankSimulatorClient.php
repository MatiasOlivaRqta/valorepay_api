<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank\BankSimulator;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;

final class BankSimulatorClient
{
    private const REQUEST_TIMEOUT_SECONDS = 10;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $bank,
        private readonly string $apiKey,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function findCvusByCuit(string $cuit): array
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->get($this->baseUrl.'/api/v1/banks/'.$this->bank.'/cvus', ['cuit' => $cuit]);
        } catch (ConnectionException $exception) {
            if (str_contains($exception->getMessage(), 'cURL error 28')) {
                throw new BankUnavailableException;
            }

            throw new BankRejectedException;
        }

        if ($response->serverError()) {
            throw new BankRejectedException;
        }

        $response = $response->throw()->json();

        return is_array($response) ? $response : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createCvu(array $payload): array
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->post($this->baseUrl.'/api/v1/banks/'.$this->bank.'/cvus', $payload);
        } catch (ConnectionException $exception) {
            if (str_contains($exception->getMessage(), 'cURL error 28')) {
                throw new BankUnavailableException;
            }

            throw new BankRejectedException;
        }

        if ($response->serverError()) {
            throw new BankRejectedException;
        }

        $response = $response->throw()->json();

        return is_array($response) ? $response : [];
    }

    public function assignAlias(string $cvu, string $alias): Response
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->put($this->baseUrl.'/api/v1/banks/'.$this->bank.'/cvus/'.$cvu.'/alias', [
                'alias' => $alias,
            ]);
        } catch (ConnectionException $exception) {
            if (str_contains($exception->getMessage(), 'cURL error 28')) {
                throw new BankUnavailableException;
            }

            throw new BankRejectedException;
        }

        if ($response->serverError()) {
            throw new BankRejectedException;
        }

        return $response;
    }

    public function isAliasTaken(string $alias): bool
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->get($this->baseUrl.'/api/v1/banks/'.$this->bank.'/accounts/alias/'.rawurlencode($alias));
        } catch (ConnectionException $exception) {
            if (str_contains($exception->getMessage(), 'cURL error 28')) {
                throw new BankUnavailableException;
            }

            throw new BankRejectedException;
        }

        if ($response->serverError()) {
            throw new BankRejectedException;
        }

        if ($response->notFound()) {
            return false;
        }

        return $response->throw()->ok();
    }

    public function closeCvu(string $cvu): Response
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->post($this->baseUrl.'/api/v1/banks/'.$this->bank.'/cvus/'.$cvu.'/close');
        } catch (ConnectionException $exception) {
            if (str_contains($exception->getMessage(), 'cURL error 28')) {
                throw new BankUnavailableException;
            }

            throw new BankRejectedException;
        }

        if ($response->serverError()) {
            throw new BankRejectedException;
        }

        return $response;
    }
}
