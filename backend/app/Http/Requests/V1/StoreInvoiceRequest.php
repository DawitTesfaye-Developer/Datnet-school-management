<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'student_id' => ['required_without:section_id', 'nullable', 'uuid', 'exists:students,id'],
            'section_id' => ['required_without:student_id', 'nullable', 'uuid', 'exists:sections,id'],
            'fee_structure_id' => ['required', 'uuid', 'exists:fee_structures,id'],
            'term_id' => ['nullable', 'uuid', 'exists:terms,id'],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
