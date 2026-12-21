<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'instructions' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'due_at' => ['sometimes', 'date'],
            'max_score' => ['sometimes', 'numeric', 'min:1', 'max:1000'],
            'allow_late_submission' => ['sometimes', 'boolean'],
            'allow_resubmission' => ['sometimes', 'boolean'],
        ];
    }
}
