<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\ReportService;
use App\Support\SchoolContext;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportService $service) {}

    private function requirePerm(Request $request, string $perm): School
    {
        abort_unless($request->user()->hasPermissionTo($perm), 403);
        $school = app(SchoolContext::class)->get()
            ?? School::findOrFail($request->user()->school_id);
        return $school;
    }

    public function attendance(Request $request)
    {
        $school = $this->requirePerm($request, 'report.view');
        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'section_id' => ['nullable', 'uuid', 'exists:sections,id'],
        ]);

        return response()->json([
            'data' => $this->service->attendanceSummary(
                $school,
                $request->input('from'),
                $request->input('to'),
                $request->input('section_id'),
            ),
        ]);
    }

    public function finance(Request $request)
    {
        $school = $this->requirePerm($request, 'report.view');
        $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        return response()->json([
            'data' => $this->service->financeSummary(
                $school,
                $request->input('from'),
                $request->input('to'),
            ),
        ]);
    }

    public function enrollment(Request $request)
    {
        $school = $this->requirePerm($request, 'report.view');
        return response()->json([
            'data' => $this->service->enrollmentSummary(
                $school,
                $request->input('academic_year_id'),
            ),
        ]);
    }
}
