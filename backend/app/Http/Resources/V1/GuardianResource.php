<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GuardianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'pivot' => $this->whenPivotLoaded('student_guardians', fn () => [
                'is_primary' => (bool) $this->pivot->is_primary,
                'relation' => $this->pivot->relation,
            ]),
        ];
    }
}
