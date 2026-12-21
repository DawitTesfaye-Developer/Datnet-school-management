<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateAttendanceSessionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
            'date' => ['required', 'date'],
            'session_type' => ['required', 'in:daily,period'],
            'period' => ['nullable', 'integer', 'min:1', 'max:12', 'required_if:session_type,period'],
            'subject_id' => ['nullable', 'uuid', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'uuid', 'exists:teachers,id'],
            'term_id' => ['nullable', 'uuid', 'exists:terms,id'],
        ];
    }
}