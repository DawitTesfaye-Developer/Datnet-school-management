<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetAllocationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'asset_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:assets,id'],
            'employee_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:employees,id'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
