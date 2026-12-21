<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransportRouteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'vehicle_id' => $this->vehicle_id,
            'driver_name' => $this->driver_name,
            'driver_phone' => $this->driver_phone,
            'fee_amount' => $this->fee_amount,
            'is_active' => $this->is_active,
        ];
    }
}
