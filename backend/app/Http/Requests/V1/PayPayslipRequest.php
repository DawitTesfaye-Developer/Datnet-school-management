<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class PayPayslipRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:cash,bank_transfer,cheque,mobile_money,online'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
