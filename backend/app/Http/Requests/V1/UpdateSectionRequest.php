<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:30'],
            'grade_level_id' => ['sometimes', 'uuid', 'exists:grade_levels, id'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:200'],
        ];
    }
}
