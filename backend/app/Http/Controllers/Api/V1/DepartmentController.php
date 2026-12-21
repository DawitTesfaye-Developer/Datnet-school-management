<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreDepartmentRequest;
use App\Http\Requests\V1\UpdateDepartmentRequest;
use App\Http\Resources\V1\DepartmentResource;
use App\Models\Department;

class DepartmentController extends BaseCrudController
{
    protected function modelClass(): string { return Department::class; }
    protected function resourceClass(): string { return DepartmentResource::class; }
    protected function storeRequestClass(): string { return StoreDepartmentRequest::class; }
    protected function updateRequestClass(): string { return UpdateDepartmentRequest::class; }
}
