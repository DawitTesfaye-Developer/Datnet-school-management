<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\BulkGradesRequest;
use App\Http\Requests\V1\CorrectGradeRequest;
use App\Http\Resources\V1\GradeResource;
use App\Models\ExamSubject;
use App\Models\Grade;
use App\Services\GradingService;
use DomainException;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    public function __construct(private GradingService $grading) {}

    /**
     * List grades for an exam_subject, with the enrolled roster.
     * Returns existing grades and (optionally) includes students without grades yet.
     */
    public function index(Request $request)
    {
        $request->validate([
            'exam_subject_id' => ['required', 'uuid', 'exists:exam_subjects,id'],
        ]);

        $subject = ExamSubject::with(['exam', 'subject', 'gradeLevel'])->findOrFail($request->query('exam_subject_id'));
        $this->authorize('viewAny', Grade::class);

        $grades = $subject->grades()->with('student')->get()->keyBy('student_id');

        // Include roster: students enrolled in the exam's academic year for this grade level.
        $students = \App\Models\Student::query()
            ->whereHas('enrollments', function ($q) use ($subject) {
                $q->where('academic_year_id', $subject->exam->academic_year_id)
                  ->whereHas('section', fn ($s) => $s->where('grade_level_id', $subject->grade_level_id));
            })
            ->orderBy('last_name')->orderBy('first_name')
            ->get();

        return response()->json([
            'data' => [
                'exam_subject' => new \App\Http\Resources\V1\ExamSubjectResource($subject),
                'roster' => $students->map(fn ($s) => [
                    'student_id' => $s->id,
                    'student_number' => $s->student_number,
                    'full_name' => trim("{$s->first_name} {$s->middle_name} {$s->last_name}"),
                    'grade' => $grades->get($s->id) ? new GradeResource($grades->get($s->id)) : null,
                ]),
            ],
        ]);
    }

    public function bulkEnter(string $examSubjectId, BulkGradesRequest $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        $this->authorize('viewAny', Grade::class);
        abort_unless($request->user()->hasPermissionTo('grade.enter'), 403, 'Missing grade.enter.');

        try {
            $saved = $this->grading->bulkEnter($subject, $request->validated()['grades'], $request->user()->id);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return GradeResource::collection(
            collect($saved)->map->load('student')
        );
    }

    public function submit(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless($request->user()->hasPermissionTo('grade.enter'), 403);

        try {
            $subject = $this->grading->submitSubject($subject, $request->user()->id);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new \App\Http\Resources\V1\ExamSubjectResource($subject->load(['subject', 'gradeLevel', 'grades']));
    }

    public function review(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless($request->user()->hasPermissionTo('grade.review'), 403);

        try {
            $subject = $this->grading->reviewSubject($subject, $request->user()->id);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new \App\Http\Resources\V1\ExamSubjectResource($subject->load(['subject', 'gradeLevel', 'grades']));
    }

    public function correct(string $gradeId, CorrectGradeRequest $request)
    {
        $grade = Grade::with('examSubject.exam')->findOrFail($gradeId);
        $this->authorize('correct', $grade);

        try {
            $grade = $this->grading->correctGrade(
                $grade,
                (float) $request->input('score'),
                $request->input('reason'),
                $request->user()->id,
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new GradeResource($grade->load('student'));
    }
}