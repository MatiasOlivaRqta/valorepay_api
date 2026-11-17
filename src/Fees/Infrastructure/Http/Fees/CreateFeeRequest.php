<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use Illuminate\Foundation\Http\FormRequest;

final class CreateFeeRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'customer_id' => ['required_with:cvu_id', 'nullable', 'uuid'],
            'cvu_id' => ['nullable', 'uuid'],
            'type' => ['required', 'in:DEP,WDW'],
            'method' => ['required', 'in:cvu,card,qr'],
            'fee_percentage' => ['required', 'integer', 'between:0,10000'],
            'fee_fix' => ['required', 'integer', 'between:0,99999999'],
        ];
    }
}
