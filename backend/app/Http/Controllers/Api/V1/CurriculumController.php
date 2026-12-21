<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreCurriculumRequest;
use App\Http\Requests\V1\UpdateCurriculumRequest;
use App\Http\Resources\V1\CurriculumResource;
use App\Models\Curriculum;

class CurriculumController extends BaseCrudController
{
    protected function modelClass(): string { return Curriculum::class; }
    protected function resourceClass(): string { return CurriculumResource::class; }
    protected function storeRequestClass(): string { return StoreCurriculumRequest::class; }
    protected function updateRequestClass(): string { return UpdateCurriculumRequest::class; }
}
