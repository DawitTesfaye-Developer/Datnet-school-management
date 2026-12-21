<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreLibraryLoanRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'book_copy_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:book_copies,id'],
            'student_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:students,id'],
            'due_at' => [$isUpdate ? 'sometimes' : 'required', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
