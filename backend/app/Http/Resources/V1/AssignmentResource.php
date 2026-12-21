<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'instructions' => $this->instructions,
            'due_at' => $this->due_at?->toIso8601String(),
            'max_score' => $this->max_score,
            'allow_late_submission' => $this->allow_late_submission,
            'allow_resubmission' => $this->allow_resubmission,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'section' => new SectionResource($this->whenLoaded('section')),
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher ? [
                'id' => $this->teacher->id,
                'name' => trim($this->teacher->first_name.' '.$this->teacher->last_name),
            ] : null),
            'attachments' => AssignmentAttachmentResource::collection($this->whenLoaded('attachments')),
            'submissions_count' => $this->whenLoaded('submissions', fn () => $this->submissions->count()),
            'my_submission' => new SubmissionResource($this->whenLoaded('mySubmission')),
        ];
    }
}
