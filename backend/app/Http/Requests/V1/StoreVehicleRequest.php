<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'plate_number' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:50'],
            'model' => ['sometimes', 'nullable', 'string', 'max:150'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'status' => ['sometimes', 'nullable', 'in:active,maintenance,retired'],
            'purchase_date' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
