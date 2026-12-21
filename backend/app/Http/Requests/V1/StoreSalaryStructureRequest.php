<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalaryStructureRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.name' => ['required', 'string', 'max:100'],
            'components.*.type' => ['required', 'in:allowance,deduction'],
            'components.*.amount_type' => ['required', 'in:fixed,percentage'],
            'components.*.amount' => ['required', 'numeric', 'min:0'],
            'components.*.is_taxable' => ['boolean'],
            'components.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
