<?php

namespace App\Http\Requests\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreTimetableSlotRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'subject_id' => ['required', 'uuid', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'uuid', 'exists:teachers,id'],
            'classroom_id' => ['nullable', 'uuid', 'exists:classrooms,id'],
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->any()) return;

            // No two slots for the same section/teacher/classroom may overlap on the same day.
            $conflict = \App\Models\TimetableSlot::query()
                ->where('day_of_week', $this->input('day_of_week'))
                ->where(function ($q) {
                    $q->where('section_id', $this->input('section_id'));
                    if ($this->input('teacher_id')) {
                        $q->orWhere('teacher_id', $this->input('teacher_id'));
                    }
                    if ($this->input('classroom_id')) {
                        $q->orWhere('classroom_id', $this->input('classroom_id'));
                    }
                })
                ->where(function ($q) {
                    $q->where('start_time', '<', $this->input('end_time'))
                      ->where('end_time', '>', $this->input('start_time'));
                })
                ->exists();

            if ($conflict) {
                $v->errors()->add('start_time', 'This slot conflicts with an existing timetable entry.');
            }
        });
    }
}