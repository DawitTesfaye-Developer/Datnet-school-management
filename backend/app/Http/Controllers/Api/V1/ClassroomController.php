<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreClassroomRequest;
use App\Http\Requests\V1\UpdateClassroomRequest;
use App\Http\Resources\V1\ClassroomResource;
use App\Models\Classroom;

class ClassroomController extends BaseCrudController
{
    protected function modelClass(): string { return Classroom::class; }
    protected function resourceClass(): string { return ClassroomResource::class; }
    protected function storeRequestClass(): string { return StoreClassroomRequest::class; }
    protected function updateRequestClass(): string { return UpdateClassroomRequest::class; }
}
