<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreDisciplineIncidentRequest;
use App\Http\Resources\V1\DisciplineIncidentResource;
use App\Models\DisciplineIncident;

class DisciplineIncidentController extends BaseCrudController
{
    protected function modelClass(): string { return DisciplineIncident::class; }
    protected function resourceClass(): string { return DisciplineIncidentResource::class; }
    protected function storeRequestClass(): string { return StoreDisciplineIncidentRequest::class; }
    protected function updateRequestClass(): string { return StoreDisciplineIncidentRequest::class; }
    protected function with(): array { return ['student']; }
    protected function filterable(): array { return ['incident_type', 'status', 'student_id']; }
}
