<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'total_weighted_score' => $this->total_weighted_score,
            'average_score' => $this->average_score,
            'overall_grade' => $this->overall_grade,
            'gpa_points' => $this->gpa_points,
            'rank_in_class' => $this->rank_in_class,
            'class_size' => $this->class_size,
            'attendance_percentage' => $this->attendance_percentage,
            'remarks' => $this->remarks,
            'student' => new StudentResource($this->whenLoaded('student')),
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'term' => new TermResource($this->whenLoaded('term')),
            'section' => new SectionResource($this->whenLoaded('section')),
            'entries' => ReportCardEntryResource::collection($this->whenLoaded('entries')),
        ];
    }
}
