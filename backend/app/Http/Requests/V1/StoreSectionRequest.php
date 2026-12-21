<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:30'],
            'grade_level_id' => ['required', 'uuid', 'exists:grade_levels,id'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
        ];
    }
}
