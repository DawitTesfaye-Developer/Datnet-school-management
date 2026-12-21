<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
            'audience' => ['required', 'in:all,role,section'],
            'target_role' => ['required_if:audience,role', 'nullable', 'string', 'max:32'],
            'target_section_id' => ['required_if:audience,section', 'nullable', 'uuid', 'exists:sections,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'publish_now' => ['boolean'],
        ];
    }
}
