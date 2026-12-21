<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreDisciplineActionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'incident_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:discipline_incidents,id'],
            'action_type' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:50'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'effective_from' => ['sometimes', 'nullable', 'date'],
            'effective_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
