<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradingScaleItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'grade' => $this->grade,
            'min_score' => $this->min_score,
            'gpa_points' => $this->gpa_points,
            'description' => $this->description,
        ];
    }
}
