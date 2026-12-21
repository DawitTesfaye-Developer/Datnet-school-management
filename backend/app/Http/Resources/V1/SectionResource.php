<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'capacity' => $this->capacity,
            'grade_level_id' => $this->grade_level_id,
            'grade_level' => new GradeLevelResource($this->whenLoaded('gradeLevel')),
        ];
    }
}
