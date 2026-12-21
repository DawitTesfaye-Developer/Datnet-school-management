<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreStudentTransportAssignmentRequest;
use App\Http\Resources\V1\StudentTransportAssignmentResource;
use App\Models\StudentTransportAssignment;

class StudentTransportAssignmentController extends BaseCrudController
{
    protected function modelClass(): string { return StudentTransportAssignment::class; }
    protected function resourceClass(): string { return StudentTransportAssignmentResource::class; }
    protected function storeRequestClass(): string { return StoreStudentTransportAssignmentRequest::class; }
    protected function updateRequestClass(): string { return StoreStudentTransportAssignmentRequest::class; }
    protected function with(): array { return ['student', 'route', 'academicYear']; }
    protected function filterable(): array { return ['is_active', 'route_id']; }
}
