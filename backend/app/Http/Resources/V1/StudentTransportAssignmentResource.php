<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentTransportAssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'route_id' => $this->route_id,
            'academic_year_id' => $this->academic_year_id,
            'fee_amount' => $this->fee_amount,
            'is_active' => $this->is_active,
        ];
    }
}
