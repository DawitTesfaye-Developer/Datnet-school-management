<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreSectionRequest;
use App\Http\Requests\V1\UpdateSectionRequest;
use App\Http\Resources\V1\SectionResource;
use App\Models\Section;

class SectionController extends BaseCrudController
{
    protected function modelClass(): string { return Section::class; }
    protected function resourceClass(): string { return SectionResource::class; }
    protected function storeRequestClass(): string { return StoreSectionRequest::class; }
    protected function updateRequestClass(): string { return UpdateSectionRequest::class; }
}
