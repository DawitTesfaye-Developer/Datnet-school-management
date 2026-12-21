<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherSubjectAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'teacher_id' => $this->teacher_id,
            'subject_id' => $this->subject_id,
            'section_id' => $this->section_id,
            'academic_year_id' => $this->academic_year_id,
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher ? [
                'id' => $this->teacher->id,
                'name' => trim($this->teacher->first_name.' '.$this->teacher->last_name),
            ] : null),
            'subject' => SubjectResource::make($this->whenLoaded('subject')),
            'section' => $this->whenLoaded('section', fn () => [
                'id' => $this->section->id,
                'name' => $this->section->name,
                'grade_level' => $this->section->gradeLevel
                    ? GradeLevelResource::make($this->section->gradeLevel) : null,
            ]),
            'academic_year' => AcademicYearResource::make($this->whenLoaded('academicYear')),
        ];
    }
}