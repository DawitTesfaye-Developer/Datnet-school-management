<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreAssetAllocationRequest;
use App\Http\Resources\V1\AssetAllocationResource;
use App\Models\AssetAllocation;

class AssetAllocationController extends BaseCrudController
{
    protected function modelClass(): string { return AssetAllocation::class; }
    protected function resourceClass(): string { return AssetAllocationResource::class; }
    protected function storeRequestClass(): string { return StoreAssetAllocationRequest::class; }
    protected function updateRequestClass(): string { return StoreAssetAllocationRequest::class; }
    protected function with(): array { return ['asset', 'employee']; }
    protected function filterable(): array { return ['employee_id', 'asset_id']; }
}
