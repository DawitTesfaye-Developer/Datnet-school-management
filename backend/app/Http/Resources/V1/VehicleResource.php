<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plate_number' => $this->plate_number,
            'model' => $this->model,
            'capacity' => $this->capacity,
            'status' => $this->status,
            'purchase_date' => $this->purchase_date?->toIso8601String(),
            'notes' => $this->notes,
        ];
    }
}
