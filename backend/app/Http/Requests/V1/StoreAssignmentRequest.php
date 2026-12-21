<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
            'teacher_id' => ['nullable', 'uuid', 'exists:teachers,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'due_at' => ['required', 'date', 'after:now'],
            'max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'allow_late_submission' => ['boolean'],
            'allow_resubmission' => ['boolean'],
        ];
    }
}
