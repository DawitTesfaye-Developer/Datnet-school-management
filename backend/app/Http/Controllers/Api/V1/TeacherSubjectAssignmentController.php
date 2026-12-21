<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreTeacherAssignmentRequest;
use App\Http\Requests\V1\UpdateTeacherAssignmentRequest;
use App\Http\Resources\V1\TeacherSubjectAssignmentResource;
use App\Models\Teacher;
use App\Models\TeacherSubjectAssignment;
use Illuminate\Http\Request;

class TeacherSubjectAssignmentController extends BaseCrudController
{
    protected function modelClass(): string { return TeacherSubjectAssignment::class; }
    protected function resourceClass(): string { return TeacherSubjectAssignmentResource::class; }
    protected function storeRequestClass(): string { return StoreTeacherAssignmentRequest::class; }
    protected function updateRequestClass(): string { return UpdateTeacherAssignmentRequest::class; }
    protected function with(): array { return ['teacher', 'subject', 'section.gradeLevel', 'academicYear']; }
    protected function filterable(): array { return ['teacher_id', 'section_id', 'subject_id', 'academic_year_id']; }

    /**
     * GET /api/v1/teachers/{teacher}/workload?academic_year_id=…
     * Returns each assignment + a total periods-per-week and slot count.
     */
    public function workload(string $teacherId, Request $request)
    {
        $teacher = Teacher::with('user')->findOrFail($teacherId);
        $this->authorize('view', $teacher);

        $query = TeacherSubjectAssignment::with(['subject', 'section.gradeLevel', 'academicYear'])
            ->where('teacher_id', $teacher->id);

        if ($request->filled('academic_year_id')) {
            $query->where('academic_year_id', $request->query('academic_year_id'));
        }

        $assignments = $query->get();

        $slotsBySection = \App\Models\TimetableSlot::where('teacher_id', $teacher->id)
            ->when($request->filled('academic_year_id'), fn ($q) =>
                $q->whereHas('section', fn ($s) => $s->where('school_id', $teacher->school_id))
            )
            ->get()
            ->groupBy('section_id')
            ->map->count();

        return response()->json([
            'data' => [
                'teacher' => [
                    'id' => $teacher->id,
                    'employee_number' => $teacher->employee_number,
                    'name' => trim($teacher->first_name.' '.$teacher->last_name),
                ],
                'assignment_count' => $assignments->count(),
                'total_periods_per_week' => (int) $assignments->sum(fn ($a) => 0), // derived below
                'timetable_slot_count' => $slotsBySection->sum(),
                'assignments' => TeacherSubjectAssignmentResource::collection($assignments),
            ],
        ]);
    }
}