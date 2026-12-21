<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DisciplineIncidentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'reported_by' => $this->reported_by,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'incident_type' => $this->incident_type,
            'category' => $this->category,
            'title' => $this->title,
            'description' => $this->description,
            'location' => $this->location,
            'status' => $this->status,
            'severity_points' => $this->severity_points,
        ];
    }
}
