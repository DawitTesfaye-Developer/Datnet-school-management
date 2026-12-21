<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransportRouteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'vehicle_id' => ['sometimes', 'nullable', 'uuid', 'exists:vehicles,id'],
            'driver_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'driver_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'fee_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
