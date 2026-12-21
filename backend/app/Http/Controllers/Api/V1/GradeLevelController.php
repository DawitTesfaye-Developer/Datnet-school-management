<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreGradeLevelRequest;
use App\Http\Requests\V1\UpdateGradeLevelRequest;
use App\Http\Resources\V1\GradeLevelResource;
use App\Models\GradeLevel;

class GradeLevelController extends BaseCrudController
{
    protected function modelClass(): string { return GradeLevel::class; }
    protected function resourceClass(): string { return GradeLevelResource::class; }
    protected function storeRequestClass(): string { return StoreGradeLevelRequest::class; }
    protected function updateRequestClass(): string { return UpdateGradeLevelRequest::class; }
}
