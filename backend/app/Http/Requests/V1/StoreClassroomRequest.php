<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreClassroomRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'building' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'integer'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }
}
