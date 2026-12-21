<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradeLevelRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'level' => ['required', 'integer', 'min:1', 'max:20'],
            'stage' => ['nullable', 'string', 'max:50'],
        ];
    }
}
