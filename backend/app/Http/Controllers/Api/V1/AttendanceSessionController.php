<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CreateAttendanceSessionRequest;
use App\Http\Requests\V1\SaveAttendanceRecordsRequest;
use App\Http\Resources\V1\AttendanceSessionResource;
use App\Models\AttendanceSession;
use App\Services\AttendanceService;
use App\Support\SchoolContext;
use DomainException;
use Illuminate\Http\Request;

class AttendanceSessionController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', AttendanceSession::class);

        $query = AttendanceSession::with(['section.gradeLevel', 'subject', 'teacher'])
            ->orderByDesc('date');

        foreach (['section_id', 'status', 'session_type', 'teacher_id', 'academic_year_id'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }
        if ($request->filled('date'))  $query->whereDate('date', $request->query('date'));
        if ($request->filled('from'))  $query->whereDate('date', '>=', $request->query('from'));
        if ($request->filled('to'))    $query->whereDate('date', '<=', $request->query('to'));

        return AttendanceSessionResource::collection($query->paginate(20));
    }

    public function show(string $id)
    {
        $session = AttendanceSession::with(['section.gradeLevel', 'subject', 'teacher', 'records.student'])
            ->findOrFail($id);
        $this->authorize('view', $session);

        return new AttendanceSessionResource($session);
    }

    public function store(CreateAttendanceSessionRequest $request)
    {
        $this->authorize('create', AttendanceSession::class);

        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $session = $this->attendance->findOrCreateSession(
            array_merge($request->validated(), ['school_id' => $school->id]),
            $request->user()->id,
        );

        $response = (new AttendanceSessionResource(
            $session->load(['section.gradeLevel', 'subject', 'teacher', 'records.student'])
        ))->response();
        $response->setStatusCode(201);
        return $response;
    }

    public function saveRecords(string $id, SaveAttendanceRecordsRequest $request)
    {
        $session = AttendanceSession::findOrFail($id);
        $this->authorize('update', $session);

        try {
            $updated = $this->attendance->saveRecords($session, $request->validated()['records']);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new AttendanceSessionResource(
            $updated->load(['section.gradeLevel', 'subject', 'records.student'])
        );
    }

    public function submit(string $id)
    {
        $session = AttendanceSession::findOrFail($id);
        $this->authorize('submit', $session);

        try {
            $session = $this->attendance->submit($session);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new AttendanceSessionResource($session->load(['records.student']));
    }

    public function approve(string $id, Request $request)
    {
        $session = AttendanceSession::findOrFail($id);
        $this->authorize('approve', $session);

        try {
            $session = $this->attendance->approve($session, $request->user()->id);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new AttendanceSessionResource($session->load(['records.student']));
    }

    public function returnToDraft(string $id)
    {
        $session = AttendanceSession::findOrFail($id);
        $this->authorize('returnToDraft', $session);

        try {
            $session = $this->attendance->returnToDraft($session);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new AttendanceSessionResource($session->load(['records.student']));
    }

    public function destroy(string $id)
    {
        $session = AttendanceSession::findOrFail($id);
        $this->authorize('delete', $session);

        $session->delete();

        return response()->noContent();
    }

    public function studentSummary(string $studentId, Request $request)
    {
        $this->authorize('viewAny', AttendanceSession::class);

        return response()->json([
            'data' => $this->attendance->studentSummary(
                $studentId,
                $request->query('from'),
                $request->query('to'),
            ),
        ]);
    }
}