<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class ApproveAdmissionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            // Both optional; if one is supplied the other must be too.
            'section_id' => ['nullable', 'uuid', 'exists:sections,id', 'required_with:academic_year_id'],
            'academic_year_id' => ['nullable', 'uuid', 'exists:academic_years,id', 'required_with:section_id'],
        ];
    }
}