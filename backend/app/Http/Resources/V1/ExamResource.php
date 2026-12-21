<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'weight' => $this->weight,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'academic_year_id' => $this->academic_year_id,
            'term_id' => $this->term_id,
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'term' => new TermResource($this->whenLoaded('term')),
            'subjects' => ExamSubjectResource::collection($this->whenLoaded('subjects')),
        ];
    }
}
