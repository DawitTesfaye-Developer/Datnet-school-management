<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportCardEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => new SubjectResource($this->whenLoaded('subject')),
            'weighted_score' => $this->weighted_score,
            'max_possible' => $this->max_possible,
            'letter_grade' => $this->letter_grade,
            'gpa_points' => $this->gpa_points,
            'remarks' => $this->remarks,
        ];
    }
}
