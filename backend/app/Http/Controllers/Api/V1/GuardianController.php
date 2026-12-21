<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreGuardianRequest;
use App\Http\Requests\V1\UpdateGuardianRequest;
use App\Http\Resources\V1\GuardianResource;
use App\Models\Guardian;

class GuardianController extends BaseCrudController
{
    protected function modelClass(): string { return Guardian::class; }
    protected function resourceClass(): string { return GuardianResource::class; }
    protected function storeRequestClass(): string { return StoreGuardianRequest::class; }
    protected function updateRequestClass(): string { return UpdateGuardianRequest::class; }
}
