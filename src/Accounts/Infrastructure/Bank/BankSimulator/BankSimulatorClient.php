<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank\BankSimulator;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class BankSimulatorClient
{
    private const REQUEST_TIMEOUT_SECONDS = 10;

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createCvu(array $payload): array
    {
        $response = Http::withHeaders([
            'X-Api-Key' => config('banks.bank_a.api_key'),
        ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->post(config('banks.base_url').'/api/v1/banks/a/cvus', $payload)->throw()->json();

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
}
