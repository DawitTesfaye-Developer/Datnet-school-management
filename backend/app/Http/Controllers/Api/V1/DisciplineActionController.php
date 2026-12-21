<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreDisciplineActionRequest;
use App\Http\Resources\V1\DisciplineActionResource;
use App\Models\DisciplineAction;

class DisciplineActionController extends BaseCrudController
{
    protected function modelClass(): string { return DisciplineAction::class; }
    protected function resourceClass(): string { return DisciplineActionResource::class; }
    protected function storeRequestClass(): string { return StoreDisciplineActionRequest::class; }
    protected function updateRequestClass(): string { return StoreDisciplineActionRequest::class; }
    protected function with(): array { return ['incident']; }
    protected function filterable(): array { return ['incident_id', 'action_type']; }
}
