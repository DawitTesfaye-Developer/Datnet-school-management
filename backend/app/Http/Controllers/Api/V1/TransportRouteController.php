<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreTransportRouteRequest;
use App\Http\Resources\V1\TransportRouteResource;
use App\Models\TransportRoute;

class TransportRouteController extends BaseCrudController
{
    protected function modelClass(): string { return TransportRoute::class; }
    protected function resourceClass(): string { return TransportRouteResource::class; }
    protected function storeRequestClass(): string { return StoreTransportRouteRequest::class; }
    protected function updateRequestClass(): string { return StoreTransportRouteRequest::class; }
    protected function with(): array { return ['vehicle']; }
    protected function filterable(): array { return ['is_active']; }
}
