<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'employee_id' => $this->employee_id,
            'allocated_at' => $this->allocated_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'notes' => $this->notes,
            'allocated_by' => $this->allocated_by,
            'returned_to' => $this->returned_to,
        ];
    }
}
