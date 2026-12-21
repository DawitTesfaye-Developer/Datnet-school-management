<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisciplineIncidentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'student_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:students,id'],
            'occurred_at' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'incident_type' => [$isUpdate ? 'sometimes' : 'required', 'in:minor,moderate,major,severe'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'title' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'location' => ['sometimes', 'nullable', 'string', 'max:200'],
            'severity_points' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];
    }
}
