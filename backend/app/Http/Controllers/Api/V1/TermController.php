<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreTermRequest;
use App\Http\Requests\V1\UpdateTermRequest;
use App\Http\Resources\V1\TermResource;
use App\Models\Term;

class TermController extends BaseCrudController
{
    protected function modelClass(): string { return Term::class; }
    protected function resourceClass(): string { return TermResource::class; }
    protected function storeRequestClass(): string { return StoreTermRequest::class; }
    protected function updateRequestClass(): string { return UpdateTermRequest::class; }
}
