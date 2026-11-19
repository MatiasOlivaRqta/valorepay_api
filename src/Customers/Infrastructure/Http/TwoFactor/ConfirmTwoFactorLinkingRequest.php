<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\TwoFactor;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmTwoFactorLinkingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ];
    }
}
