<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Http\Transfers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use ValorePay\Payments\Application\Exceptions\IdempotencyKeyRequiredException;

final class SendTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $key = $this->header('Idempotency-Key');

        if ($key === null || trim($key) === '') {
            throw new IdempotencyKeyRequiredException;
        }

        Validator::make(['Idempotency-Key' => $key], ['Idempotency-Key' => ['required', 'string', 'max:100']])->validate();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'source_cvu_id' => ['required', 'uuid'],
            'destination' => ['required', 'string', 'max:100'],
            'amount_in_cents' => ['required', 'integer', 'min:1', 'max:'.PHP_INT_MAX],
            'totp_code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
        ];
    }
}
