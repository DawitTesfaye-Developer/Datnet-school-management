<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\EnrollmentResource;
use App\Models\Enrollment;
use App\Services\AuditLogger;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Enrollment::class);

        $query = Enrollment::with(['student', 'section.gradeLevel', 'academicYear']);

        if ($request->filled('status')) $query->where('status', $request->query('status'));
        if ($request->filled('section_id')) $query->where('section_id', $request->query('section_id'));
        if ($request->filled('academic_year_id')) $query->where('academic_year_id', $request->query('academic_year_id'));

        return EnrollmentResource::collection($query->latest('enrolled_at')->paginate(20));
    }

    public function show(string $id)
    {
        $enrollment = Enrollment::with(['student', 'section.gradeLevel', 'academicYear', 'histories'])
            ->findOrFail($id);
        $this->authorize('view', $enrollment);

        return new EnrollmentResource($enrollment);
    }

    public function withdraw(string $id, Request $request, EnrollmentService $service)
    {
        $enrollment = Enrollment::findOrFail($id);
        $this->authorize('update', $enrollment);

        $request->validate(['notes' => ['nullable', 'string', 'max:500']]);

        return new EnrollmentResource($service->withdraw($enrollment, $request->input('notes')));
    }

    public function transfer(string $id, Request $request, EnrollmentService $service)
    {
        $enrollment = Enrollment::findOrFail($id);
        $this->authorize('update', $enrollment);

        $request->validate([
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $section = \App\Models\Section::findOrFail($request->input('section_id'));

        return new EnrollmentResource($service->transfer($enrollment, $section, $request->input('notes')));
    }
}