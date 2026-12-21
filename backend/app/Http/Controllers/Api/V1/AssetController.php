<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreAssetRequest;
use App\Http\Resources\V1\AssetResource;
use App\Models\Asset;

class AssetController extends BaseCrudController
{
    protected function modelClass(): string { return Asset::class; }
    protected function resourceClass(): string { return AssetResource::class; }
    protected function storeRequestClass(): string { return StoreAssetRequest::class; }
    protected function updateRequestClass(): string { return StoreAssetRequest::class; }

    protected function filterable(): array { return ['status', 'category']; }
}
