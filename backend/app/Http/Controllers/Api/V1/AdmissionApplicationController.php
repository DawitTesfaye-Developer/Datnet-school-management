<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\ApproveAdmissionRequest;
use App\Http\Requests\V1\RejectAdmissionRequest;
use App\Http\Requests\V1\StoreAdmissionApplicationRequest;
use App\Http\Resources\V1\AdmissionApplicationResource;
use App\Http\Resources\V1\StudentResource;
use App\Models\AdmissionApplication;
use App\Models\School;
use App\Services\AdmissionService;
use App\Services\NumberGenerator;
use App\Support\SchoolContext;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdmissionApplicationController extends Controller
{
    public function __construct(private AdmissionService $admissions) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', AdmissionApplication::class);

        $query = AdmissionApplication::with('gradeLevel');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $perPage = min((int) $request->query('per_page', 20), 100);

        return AdmissionApplicationResource::collection(
            $query->orderByDesc('created_at')->paginate($perPage)
        );
    }

    public function show(string $id)
    {
        $application = AdmissionApplication::with('gradeLevel')->findOrFail($id);
        $this->authorize('view', $application);

        return new AdmissionApplicationResource($application);
    }

    public function store(StoreAdmissionApplicationRequest $request, NumberGenerator $numbers)
    {
        $this->authorize('create', AdmissionApplication::class);

        $school = app(SchoolContext::class)->get()
            ?? School::findOrFail($request->input('school_id'));

        $application = DB::transaction(function () use ($request, $school, $numbers) {
            $data = $request->validated();
            $data['school_id'] = $school->id;
            $data['status'] = 'submitted';
            $data['application_number'] = $numbers->next(
                AdmissionApplication::class,
                'application_number',
                $school,
                'ADM'
            );

            return AdmissionApplication::create($data);
        });

        return new AdmissionApplicationResource($application);
    }

    public function update(string $id, StoreAdmissionApplicationRequest $request)
    {
        $application = AdmissionApplication::findOrFail($id);
        $this->authorize('update', $application);

        $application->update($request->validated());

        return new AdmissionApplicationResource($application->fresh('gradeLevel'));
    }

    public function destroy(string $id)
    {
        $application = AdmissionApplication::findOrFail($id);
        $this->authorize('delete', $application);

        $application->delete();

        return response()->noContent();
    }

    public function markUnderReview(string $id)
    {
        $application = AdmissionApplication::findOrFail($id);
        $this->authorize('update', $application);

        try {
            return new AdmissionApplicationResource(
                $this->admissions->markUnderReview($application)
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function approve(string $id, ApproveAdmissionRequest $request)
    {
        $application = AdmissionApplication::findOrFail($id);
        $this->authorize('approve', $application);

        try {
            $student = $this->admissions->approve($application, $request->validated());
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return (new StudentResource($student->load(['guardians', 'enrollments.section.gradeLevel'])))
            ->response()
            ->setStatusCode(200);
    }

    public function reject(string $id, RejectAdmissionRequest $request)
    {
        $application = AdmissionApplication::findOrFail($id);
        $this->authorize('reject', $application);

        try {
            return new AdmissionApplicationResource(
                $this->admissions->reject($application, $request->input('reason'))
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }
}