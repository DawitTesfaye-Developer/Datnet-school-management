<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'enrolled_at' => $this->enrolled_at?->toDateString(),
            'ended_at' => $this->ended_at?->toDateString(),
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'section' => new SectionResource($this->whenLoaded('section')),
            'student' => new StudentResource($this->whenLoaded('student')),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($h) => [
                'event' => $h->event,
                'meta' => $h->meta,
                'at' => $h->created_at,
            ])),
        ];
    }
}
