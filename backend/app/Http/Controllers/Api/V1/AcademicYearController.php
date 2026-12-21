<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreAcademicYearRequest;
use App\Http\Requests\V1\UpdateAcademicYearRequest;
use App\Http\Resources\V1\AcademicYearResource;
use App\Models\AcademicYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class AcademicYearController extends BaseCrudController
{
    protected function modelClass(): string { return AcademicYear::class; }
    protected function resourceClass(): string { return AcademicYearResource::class; }
    protected function storeRequestClass(): string { return StoreAcademicYearRequest::class; }
    protected function updateRequestClass(): string { return UpdateAcademicYearRequest::class; }
    protected function with(): array { return ['terms']; }
    protected function defaultSort(): string { return 'start_date'; }

    public function setCurrent(string $id)
{
    $year = $this->findOrFail($id);
    $this->authorize('update', $year);

    DB::transaction(function () use ($year) {
        AcademicYear::query()->update(['is_current' => false]);
        $year->update(['is_current' => true]);
    });

    return new AcademicYearResource($year->fresh('terms'));
}
}

