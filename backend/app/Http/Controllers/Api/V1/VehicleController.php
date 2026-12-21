<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreVehicleRequest;
use App\Http\Resources\V1\VehicleResource;
use App\Models\Vehicle;

class VehicleController extends BaseCrudController
{
    protected function modelClass(): string { return Vehicle::class; }
    protected function resourceClass(): string { return VehicleResource::class; }
    protected function storeRequestClass(): string { return StoreVehicleRequest::class; }
    protected function updateRequestClass(): string { return StoreVehicleRequest::class; }

    protected function filterable(): array { return ['status']; }
}
