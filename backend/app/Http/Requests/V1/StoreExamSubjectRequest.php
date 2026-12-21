<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamSubjectRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'grade_level_id' => ['required', 'uuid', 'exists:grade_levels,id'],
            'max_score' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_mark' => ['required', 'numeric', 'min:0', 'lte:max_score'],
            'exam_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'room' => ['nullable', 'string', 'max:50'],
        ];
    }
}