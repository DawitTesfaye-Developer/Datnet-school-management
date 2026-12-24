<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\ExamSubject;
use App\Models\Student;
use App\Support\SchoolContext;
use App\Services\NotificationDispatcher;
use Illuminate\Http\Request;

class ExamSessionController extends Controller
{
    public function index(string $examSubjectId)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.view'), 403);

        return response()->json([
            'data' => $subject->sessions()->orderByDesc('starts_at')->get()->map(fn ($s) => $this->format($s)),
        ]);
    }

    public function store(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $school = app(SchoolContext::class)->get()
            ?? \App\Models\School::findOrFail(auth()->user()->school_id);

        $session = ExamSession::create([
            'school_id' => $school->id,
            'exam_subject_id' => $subject->id,
            'title' => $validated['title'] ?? $subject->exam->name.' session',
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'notes' => $validated['notes'] ?? null,
            'opened_by' => auth()->id(),
            'status' => 'scheduled',
        ]);

        \App\Services\AuditLogger::log('exam.session.created', $session);

        // Notify enrolled students
        try {
            $notified = app(NotificationDispatcher::class)->onSessionScheduled($session);
        } catch (\Throwable $e) {
            $notified = 0;
        }

        return response()->json(['data' => $this->format($session) + ['notified_students' => $notified]], 201);
    }

    public function cancel(string $id)
    {
        $session = ExamSession::findOrFail($id);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $session->update(['status' => 'cancelled']);
        return response()->json(['data' => $this->format($session->fresh())]);
    }

    public function destroy(string $id)
    {
        $session = ExamSession::findOrFail($id);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $session->delete();
        return response()->noContent();
    }

    /** Live monitoring — teacher sees every student's state in real time. */
    public function monitor(string $id)
    {
        $session = ExamSession::with(['examSubject.exam', 'examSubject.subject', 'examSubject.gradeLevel'])
            ->findOrFail($id);
        abort_unless(auth()->user()->hasPermissionTo('exam.view'), 403);

        $subject = $session->examSubject;

        // Students enrolled in this grade
        $students = Student::query()
            ->where('school_id', $session->school_id)
            ->whereHas('enrollments', function ($q) use ($subject) {
                $q->where('status', 'active')
                  ->whereHas('section', fn ($s) => $s->where('grade_level_id', $subject->grade_level_id));
            })
            ->get();

        // Attempts started during this session
        $attempts = ExamAttempt::with('answers')
            ->where('exam_subject_id', $subject->id)
            ->where('started_at', '>=', $session->starts_at)
            ->where('started_at', '<=', $session->ends_at)
            ->get();

        $attemptsByStudent = $attempts->keyBy('student_id');
        $totalQuestions = $subject->questions()->count();

        $roster = $students->map(function ($student) use ($attemptsByStudent, $totalQuestions) {
            $a = $attemptsByStudent->get($student->id);
            $base = [
                'id' => $student->id,
                'full_name' => trim("{$student->first_name} {$student->middle_name} {$student->last_name}"),
                'student_number' => $student->student_number,
            ];

            if (!$a) {
                return [
                    'student' => $base,
                    'state' => 'not_started',
                    'answered_count' => 0,
                    'total_questions' => $totalQuestions,
                ];
            }

            $answered = $a->answers->whereNotNull('answer_text')->where('answer_text', '!=', '')->count();

            return [
                'student' => $base,
                'attempt_id' => $a->id,
                'state' => $a->status === 'in_progress' ? 'in_progress' : 'submitted',
                'started_at' => $a->started_at->toIso8601String(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'answered_count' => $answered,
                'total_questions' => $totalQuestions,
                'percentage' => $a->percentage,
                'violations_count' => $a->violations_count,
                'seconds_remaining' => $a->secondsRemaining(),
            ];
        });

        $inProgress = $roster->where('state', 'in_progress')->count();
        $submitted = $roster->where('state', 'submitted')->count();
        $notStarted = $roster->where('state', 'not_started')->count();
        $withScore = $roster->where('percentage');
        $avgPct = $withScore->count() > 0
            ? round($withScore->avg('percentage'), 2)
            : null;

        return response()->json([
            'data' => [
                'session' => $this->format($session) + ['seconds_remaining' => $session->secondsRemaining()],
                'exam' => [
                    'name' => $subject->exam->name,
                    'subject' => $subject->subject->name,
                    'grade_level' => $subject->gradeLevel->name,
                    'total_questions' => $totalQuestions,
                ],
                'stats' => [
                    'total_students' => $roster->count(),
                    'in_progress' => $inProgress,
                    'submitted' => $submitted,
                    'not_started' => $notStarted,
                    'average_percentage' => $avgPct,
                ],
                'roster' => $roster->values(),
            ],
        ]);
    }

    private function format(ExamSession $s): array
    {
        return [
            'id' => $s->id,
            'title' => $s->title,
            'starts_at' => $s->starts_at->toIso8601String(),
            'ends_at' => $s->ends_at->toIso8601String(),
            'state' => $s->state,
            'status' => $s->status,
            'notes' => $s->notes,
        ];
    }
}
