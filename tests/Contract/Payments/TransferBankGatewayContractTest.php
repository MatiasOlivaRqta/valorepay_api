<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ValorePay\Payments\Application\Contracts\BankAccount;
use ValorePay\Payments\Application\Contracts\OutgoingTransfer;
use ValorePay\Payments\Application\Exceptions\DestinationNotFoundException;
use ValorePay\Payments\Application\Exceptions\TransferRejectedException;
use ValorePay\Payments\Application\Exceptions\TransferTimedOutException;
use ValorePay\Payments\Infrastructure\Bank\BankSimulator\BankSimulatorTransferClient;
use ValorePay\Payments\Infrastructure\Bank\BankSimulator\BankSimulatorTransferGateway;

uses(TestCase::class);

const CONTRACT_DESTINATION_CVU = '0000123400000000000099';

beforeEach(function (): void {
    Http::preventStrayRequests();
    $account = ['message' => 'Account found', 'data' => ['cvu' => CONTRACT_DESTINATION_CVU, 'alias' => 'sol.arena.puerto', 'ownerName' => 'Juan Perez', 'cuit' => '20123456786', 'personType' => 'F', 'bank' => 'B', 'closedAt' => null]];
    Http::fake([
        'bank.test/api/v1/banks/*/accounts/cvu/'.CONTRACT_DESTINATION_CVU => Http::response($account, 200),
        'bank.test/api/v1/banks/*/accounts/alias/sol.arena.puerto' => Http::response($account, 200),
        'bank.test/api/v1/banks/*/accounts/*' => Http::response(['message' => 'Not found', 'data' => null, 'code' => 'NOT_FOUND'], 404),
        'bank.test/api/v1/banks/*/transfers' => Http::response(['message' => 'Transfer created', 'data' => ['id' => 'bank-transfer-1', 'status' => 'PENDING']], 202),
        'rejects.test/*' => Http::response(['message' => 'Insufficient funds', 'data' => null, 'code' => 'INSUFFICIENT_FUNDS'], 422),
        'timeout.test/*' => fn () => throw new ConnectionException('cURL error 28: Operation timed out'),
    ]);
});

function transferGateway(string $baseUrl = 'https://bank.test'): BankSimulatorTransferGateway
{
    return new BankSimulatorTransferGateway(new BankSimulatorTransferClient($baseUrl, ['A' => 'key-a', 'B' => 'key-b']));
}

function outgoingTransfer(string $provider): OutgoingTransfer
{
    return new OutgoingTransfer('transfer-1', $provider, '0000123400000000000011', new BankAccount(CONTRACT_DESTINATION_CVU, 'sol.arena.puerto', '20123456786'), 40000);
}

dataset('providers', ['A', 'B']);

it('finds a destination account by CVU and by alias', function (string $provider): void {
    $expected = new BankAccount(CONTRACT_DESTINATION_CVU, 'sol.arena.puerto', '20123456786');

    expect(transferGateway()->findAccount($provider, CONTRACT_DESTINATION_CVU))->toEqual($expected)
        ->and(transferGateway()->findAccount($provider, 'sol.arena.puerto'))->toEqual($expected);
})->with('providers');

it('throws DestinationNotFoundException for an unknown destination', function (string $provider): void {
    transferGateway()->findAccount($provider, 'no.existe.nunca');
})->with('providers')->throws(DestinationNotFoundException::class);

it('sends the transfer through the bank of the provider with the transfer id as idempotency key', function (string $provider): void {
    expect(transferGateway()->send(outgoingTransfer($provider)))->toBe('bank-transfer-1');

    Http::assertSent(fn ($request) => $request->url() === 'https://bank.test/api/v1/banks/'.strtolower($provider).'/transfers'
        && $request->hasHeader('Idempotency-Key', 'transfer-1')
        && $request->hasHeader('X-Api-Key', $provider === 'A' ? 'key-a' : 'key-b'));
})->with('providers');

it('throws TransferRejectedException when the bank rejects', function (string $provider): void {
    transferGateway('https://rejects.test')->send(outgoingTransfer($provider));
})->with('providers')->throws(TransferRejectedException::class);

it('throws TransferTimedOutException on a timeout', function (string $provider): void {
    transferGateway('https://timeout.test')->send(outgoingTransfer($provider));
})->with('providers')->throws(TransferTimedOutException::class);
