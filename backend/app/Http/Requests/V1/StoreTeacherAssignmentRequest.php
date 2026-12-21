<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreTeacherAssignmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'teacher_id' => ['required', 'uuid', 'exists:teachers,id'],
            'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
        ];
    }
}