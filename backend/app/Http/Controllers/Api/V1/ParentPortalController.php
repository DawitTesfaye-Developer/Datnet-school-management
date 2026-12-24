<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\PortalService;
use Illuminate\Http\Request;

class ParentPortalController extends Controller
{
    public function __construct(private PortalService $portal) {}

    /** List all children linked to the current parent. */
    public function index(Request $request)
    {
        $children = $this->portal->childrenOfParent($request->user());

        if ($children->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $data = $children->map(function (Student $child) {
            $overview = $this->portal->studentOverview($child);
            return [
                'id' => $child->id,
                'student_number' => $child->student_number,
                'full_name' => trim("{$child->first_name} {$child->middle_name} {$child->last_name}"),
                'grade' => $overview['enrollment']['grade'] ?? null,
                'section' => $overview['enrollment']['section'] ?? null,
                'attendance_percentage' => $overview['attendance']['percentage'],
                'latest_average' => $overview['report_cards'][0]['average_score'] ?? null,
                'latest_grade' => $overview['report_cards'][0]['overall_grade'] ?? null,
                'outstanding_fees' => $overview['fees']['outstanding'],
                'pending_assignments' => count($overview['pending_assignments']),
            ];
        });

        return response()->json(['data' => $data->values()]);
    }

    /** Full overview for one child (guarded by guardian relationship). */
    public function show(string $studentId, Request $request)
    {
        $student = Student::findOrFail($studentId);

        abort_unless(
            $this->portal->parentCanAccess($request->user(), $student),
            403,
            'You are not linked to this student.'
        );

        return response()->json([
            'data' => $this->portal->studentOverview($student),
        ]);
    }
}
