<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGradeLevelRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:50'],
            'level' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'stage' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }
}
