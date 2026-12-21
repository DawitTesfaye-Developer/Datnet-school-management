<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeStructureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'academic_year_id' => $this->academic_year_id,
            'grade_level_id' => $this->grade_level_id,
            'academic_year' => new AcademicYearResource($this->whenLoaded('academicYear')),
            'grade_level' => new GradeLevelResource($this->whenLoaded('gradeLevel')),
            'items' => FeeStructureItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
