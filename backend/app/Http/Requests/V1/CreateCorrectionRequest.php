<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class CreateCorrectionRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'new_status' => ['required', 'in:present,absent,late,excused'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}