<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTermRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:50'],
            'order' => ['sometimes', 'integer', 'min:1', 'max:10'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after:start_date'],
            'academic_year_id' => ['sometimes', 'uuid', 'exists:academic_years, id'],
        ];
    }
}
