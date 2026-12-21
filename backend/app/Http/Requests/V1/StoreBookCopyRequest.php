<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookCopyRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PATCH') || $this->isMethod('PUT');
        return [
            'book_id' => [$isUpdate ? 'sometimes' : 'required', 'uuid', 'exists:books,id'],
            'copy_code' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:50'],
            'status' => ['sometimes', 'nullable', 'in:available,borrowed,lost,damaged,retired'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
