<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreSubjectRequest;
use App\Http\Requests\V1\UpdateSubjectRequest;
use App\Http\Resources\V1\SubjectResource;
use App\Models\Subject;

class SubjectController extends BaseCrudController
{
    protected function modelClass(): string { return Subject::class; }
    protected function resourceClass(): string { return SubjectResource::class; }
    protected function storeRequestClass(): string { return StoreSubjectRequest::class; }
    protected function updateRequestClass(): string { return UpdateSubjectRequest::class; }
}
