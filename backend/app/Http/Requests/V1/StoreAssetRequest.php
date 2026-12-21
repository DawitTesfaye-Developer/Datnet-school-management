<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:200'],
            'code' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:50'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'serial_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:100'],
            'model' => ['sometimes', 'nullable', 'string', 'max:100'],
            'purchase_date' => ['sometimes', 'nullable', 'date'],
            'purchase_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'nullable', 'string', 'size:3'],
            'location' => ['sometimes', 'nullable', 'string', 'max:200'],
            'condition' => ['sometimes', 'nullable', 'in:new,good,fair,poor,damaged'],
            'status' => ['sometimes', 'nullable', 'in:available,allocated,maintenance,disposed'],
        ];
    }
}
