<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentTransportAssignmentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'student_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:students,id'],
            'route_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:transport_routes,id'],
            'academic_year_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:academic_years,id'],
            'fee_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
