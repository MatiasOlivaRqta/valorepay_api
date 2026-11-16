<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank\BankSimulator;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;

final class BankSimulatorClient
{
    private const REQUEST_TIMEOUT_SECONDS = 10;

    /**
     * @return array<string, mixed>
     */
    public function findCvusByCuit(string $cuit): array
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => config('banks.bank_a.api_key'),
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->get(config('banks.base_url').'/api/v1/banks/a/cvus', ['cuit' => $cuit]);
        } catch (ConnectionException) {
            throw new BankUnavailableException;
        }

        if ($response->serverError()) {
            throw new BankUnavailableException;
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
                'X-Api-Key' => config('banks.bank_a.api_key'),
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->post(config('banks.base_url').'/api/v1/banks/a/cvus', $payload);
        } catch (ConnectionException) {
            throw new BankUnavailableException;
        }

        if ($response->serverError()) {
            throw new BankUnavailableException;
        }

        $response = $response->throw()->json();

        return is_array($response) ? $response : [];
    }

    public function assignAlias(string $cvu, string $alias): Response
    {
        return Http::withHeaders([
            'X-Api-Key' => config('banks.bank_a.api_key'),
        ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->put(config('banks.base_url').'/api/v1/banks/a/cvus/'.$cvu.'/alias', [
            'alias' => $alias,
        ]);
    }

    public function isAliasTaken(string $alias): bool
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => config('banks.bank_a.api_key'),
            ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->get(config('banks.base_url').'/api/v1/banks/a/accounts/alias/'.rawurlencode($alias));
        } catch (ConnectionException) {
            throw new BankUnavailableException;
        }

        if ($response->serverError()) {
            throw new BankUnavailableException;
        }

        if ($response->notFound()) {
            return false;
        }

        return $response->throw()->ok();
    }
}
