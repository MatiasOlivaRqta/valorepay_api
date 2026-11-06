<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\IdentityVerification\Didit;

use Illuminate\Support\Facades\Http;

final class DiditClient
{
    private const REQUEST_TIMEOUT_SECONDS = 10;

    /**
     * @return array<string, mixed>
     */
    public function createSession(string $workflowId, string $vendorData): array
    {
        $session = Http::withHeaders([
            'x-api-key' => config('identity_verification.didit.api_key'),
        ])->timeout(self::REQUEST_TIMEOUT_SECONDS)->post(config('identity_verification.didit.base_url').'/v3/session/', [
            'workflow_id' => $workflowId,
            'vendor_data' => $vendorData,
        ])->throw()->json();

        return is_array($session) ? $session : [];
    }
}
