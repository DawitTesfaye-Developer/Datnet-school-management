<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamSubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_id' => $this->exam_id,
            'subject_id' => $this->subject_id,
            'grade_level_id' => $this->grade_level_id,
            'max_score' => $this->max_score,
            'pass_mark' => $this->pass_mark,
            'exam_date' => $this->exam_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'duration_minutes' => $this->duration_minutes,
            'room' => $this->room,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'grade_level' => new GradeLevelResource($this->whenLoaded('gradeLevel')),
            'exam' => new ExamResource($this->whenLoaded('exam')),
        ];
    }
}
