<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateFeeRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'fee_percentage' => ['required', 'integer', 'between:0,10000'],
            'fee_fix' => ['required', 'integer', 'between:0,99999999'],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }
}
