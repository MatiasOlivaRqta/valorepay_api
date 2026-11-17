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
            'customer_id' => ['present', 'nullable', 'uuid'],
            'cvu_id' => ['nullable', 'uuid', 'prohibited_if:customer_id,null'],
            'type' => ['required', 'in:DEP,WDW'],
            'method' => ['required', 'in:cvu,card,qr'],
            'fee_percentage' => ['required', 'integer', 'between:0,10000'],
            'fee_fix' => ['required', 'integer', 'between:0,99999999'],
            'code' => ['required', 'string', 'digits:6'],
        ];
    }
}
