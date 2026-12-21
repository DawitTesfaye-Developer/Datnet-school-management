<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'category' => $this->category,
            'serial_number' => $this->serial_number,
            'brand' => $this->brand,
            'model' => $this->model,
            'purchase_date' => $this->purchase_date?->toIso8601String(),
            'purchase_price' => $this->purchase_price,
            'currency' => $this->currency,
            'location' => $this->location,
            'condition' => $this->condition,
            'status' => $this->status,
        ];
    }
}
