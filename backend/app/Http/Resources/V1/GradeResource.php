<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'exam_subject_id' => $this->exam_subject_id,
            'student_id' => $this->student_id,
            'score' => $this->score,
            'is_absent' => $this->is_absent,
            'remarks' => $this->remarks,
            'entered_at' => $this->entered_at?->toIso8601String(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'published_at' => $this->published_at?->toIso8601String(),
            'student' => new StudentResource($this->whenLoaded('student')),
            'exam_subject' => new ExamSubjectResource($this->whenLoaded('examSubject')),
        ];
    }
}
