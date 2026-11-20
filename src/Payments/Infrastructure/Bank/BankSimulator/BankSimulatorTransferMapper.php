<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Bank\BankSimulator;

use Illuminate\Http\Client\Response;
use ValorePay\Payments\Application\Contracts\BankAccount;
use ValorePay\Payments\Application\Exceptions\BankUnavailableException;
use ValorePay\Payments\Application\Exceptions\DestinationNotFoundException;
use ValorePay\Payments\Application\Exceptions\TransferRejectedException;
use ValorePay\Payments\Application\Exceptions\TransferTimedOutException;

final class BankSimulatorTransferMapper
{
    public static function account(Response $response): BankAccount
    {
        if ($response->notFound()) {
            throw new DestinationNotFoundException;
        }

        if (! $response->successful()) {
            throw new BankUnavailableException;
        }

        $data = $response->json('data');

        if (! is_array($data) || ! is_string($data['cvu'] ?? null) || ! is_string($data['cuit'] ?? null)
            || preg_match('/\A[0-9]{22}\z/', $data['cvu']) !== 1
            || preg_match('/\A[0-9]{11}\z/', $data['cuit']) !== 1
            || (isset($data['alias']) && ! is_string($data['alias']))) {
            throw new BankUnavailableException;
        }

        if (($data['closedAt'] ?? null) !== null) {
            throw new DestinationNotFoundException;
        }

        return new BankAccount($data['cvu'], $data['alias'] ?? null, $data['cuit']);
    }

    public static function transferId(Response $response): string
    {
        if ($response->clientError()) {
            throw new TransferRejectedException;
        }

        $id = $response->json('data.id');

        if (! in_array($response->status(), [201, 202], true) || ! is_string($id) || $id === '') {
            throw new TransferTimedOutException;
        }

        return $id;
    }
}
