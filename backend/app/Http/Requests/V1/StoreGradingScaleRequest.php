<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradingScaleRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'is_active' => ['boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.grade' => ['required', 'string', 'max:10'],
            'items.*.min_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'items.*.gpa_points' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'items.*.description' => ['nullable', 'string', 'max:200'],
        ];
    }
}