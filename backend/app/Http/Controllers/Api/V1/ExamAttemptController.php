<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamSubject;
use App\Models\Student;
use App\Services\ExamAttemptService;
use DomainException;
use Illuminate\Http\Request;

class ExamAttemptController extends Controller
{
    public function __construct(private ExamAttemptService $service) {}

    public function start(string $examSubjectId, Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403);

        $subject = ExamSubject::with(['exam', 'subject', 'gradeLevel'])->findOrFail($examSubjectId);
        $mode = $request->input('mode', 'exam');
        abort_unless(in_array($mode, ['exam', 'practice']), 422, 'Invalid mode.');

        try {
            $attempt = $this->service->start($subject, $student, $mode, $request->input('device_info'));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        $questions = $subject->questions()->orderBy('order')->get()->map(fn ($q) => [
            'id' => $q->id,
            'question_text' => $q->question_text,
            'question_type' => $q->question_type,
            'marks' => (float) $q->marks,
            'order' => $q->order,
            'options' => $q->options,
        ]);

        $saved = $attempt->answers()->get()->mapWithKeys(fn ($a) => [$a->exam_question_id => [
            'answer_text' => $a->answer_text,
            'is_flagged' => $a->is_flagged,
            'confidence' => $a->confidence,
            'time_spent_seconds' => $a->time_spent_seconds,
        ]])->all();

        return response()->json([
            'data' => [
                'attempt_id' => $attempt->id,
                'mode' => $attempt->mode,
                'started_at' => $attempt->started_at->toIso8601String(),
                'seconds_remaining' => $attempt->secondsRemaining(),
                'violations_count' => $attempt->violations_count,
                'exam' => [
                    'id' => $subject->id,
                    'name' => $subject->exam->name,
                    'subject' => $subject->subject->name,
                    'grade_level' => $subject->gradeLevel->name,
                    'duration_minutes' => $subject->duration_minutes,
                    'max_score' => $subject->max_score,
                ],
                'questions' => $questions,
                'saved_answers' => $saved,
            ],
        ]);
    }

    public function saveAnswer(string $attemptId, Request $request)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        abort_unless($attempt->student->user_id === $request->user()->id, 403);

        $request->validate([
            'question_id' => ['required', 'uuid', 'exists:exam_questions,id'],
            'answer_text' => ['nullable', 'string', 'max:5000'],
            'is_flagged' => ['sometimes', 'boolean'],
            'confidence' => ['sometimes', 'nullable', 'in:low,medium,high'],
            'time_spent_seconds' => ['sometimes', 'integer', 'min:0'],
        ]);

        try {
            $answer = $this->service->saveAnswer(
                $attempt,
                $request->input('question_id'),
                $request->input('answer_text'),
                [
                    'is_flagged' => $request->has('is_flagged') ? $request->boolean('is_flagged') : null,
                    'confidence' => $request->input('confidence'),
                    'time_spent_seconds' => $request->input('time_spent_seconds'),
                ],
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        // Practice mode: return instant feedback
        $feedback = null;
        if ($attempt->isPractice() && $request->has('answer_text')) {
            $question = $answer->question;
            $feedback = [
                'is_correct' => $answer->is_correct,
                'correct_answer' => $question->correct_answer,
                'explanation' => $question->explanation,
                'marks_awarded' => $answer->marks_awarded,
            ];
        }

        return response()->json([
            'data' => [
                'question_id' => $answer->exam_question_id,
                'saved_at' => $answer->answered_at?->toIso8601String(),
                'seconds_remaining' => $attempt->secondsRemaining(),
                'feedback' => $feedback,
            ],
        ]);
    }

    public function recordViolation(string $attemptId, Request $request)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        abort_unless($attempt->student->user_id === $request->user()->id, 403);

        $request->validate(['type' => ['required', 'string', 'max:50']]);

        $attempt->recordViolation($request->input('type'));

        return response()->json([
            'data' => [
                'violations_count' => $attempt->violations_count,
                'warning' => $attempt->violations_count >= 3
                    ? 'Multiple violations detected. Further violations may auto-submit your exam.'
                    : null,
            ],
        ]);
    }

    public function submit(string $attemptId, Request $request)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        abort_unless($attempt->student->user_id === $request->user()->id, 403);

        try {
            $attempt = $this->service->submit($attempt);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $this->service->result($attempt)]);
    }

    public function result(string $attemptId, Request $request)
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        abort_unless($attempt->student->user_id === $request->user()->id, 403);

        if (!$attempt->isSubmitted()) {
            abort(422, 'Exam has not been submitted yet.');
        }

        return response()->json(['data' => $this->service->result($attempt)]);
    }

    public function history(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403);

        $attempts = ExamAttempt::with(['examSubject.subject', 'examSubject.exam'])
            ->where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'graded'])
            ->orderByDesc('submitted_at')
            ->get()
            ->map(fn ($a) => [
                'attempt_id' => $a->id,
                'exam' => $a->examSubject->exam->name,
                'subject' => $a->examSubject->subject->name,
                'mode' => $a->mode,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'percentage' => $a->percentage,
                'status' => $a->status,
            ]);

        return response()->json(['data' => $attempts]);
    }

    /** List all attempts for an exam_subject (teacher view). */
    public function listBySubject(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::with(['exam', 'subject', 'gradeLevel'])->findOrFail($examSubjectId);
        abort_unless($request->user()->hasPermissionTo('exam.view'), 403);

        $query = ExamAttempt::with(['student', 'answers'])
            ->where('exam_subject_id', $subject->id);

        foreach (['status', 'mode'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }

        if ($request->filled('min_score')) {
            $query->where('percentage', '>=', $request->query('min_score'));
        }
        if ($request->filled('max_score')) {
            $query->where('percentage', '<=', $request->query('max_score'));
        }

        $attempts = $query->orderByDesc('submitted_at')->orderByDesc('created_at')->paginate(50);

        return response()->json([
            'data' => $attempts->map(fn ($a) => [
                'id' => $a->id,
                'student' => [
                    'id' => $a->student->id,
                    'full_name' => trim("{$a->student->first_name} {$a->student->middle_name} {$a->student->last_name}"),
                    'student_number' => $a->student->student_number,
                ],
                'mode' => $a->mode,
                'status' => $a->status,
                'started_at' => $a->started_at?->toIso8601String(),
                'submitted_at' => $a->submitted_at?->toIso8601String(),
                'duration_seconds' => $a->duration_seconds,
                'percentage' => $a->percentage,
                'obtained_marks' => $a->obtained_marks,
                'total_marks' => $a->total_marks,
                'violations_count' => $a->violations_count,
                'answered_count' => $a->answers->whereNotNull('answer_text')->where('answer_text', '!=', '')->count(),
                'correct_count' => $a->answers->where('is_correct', true)->count(),
            ]),
            'meta' => [
                'total' => $attempts->total(),
                'current_page' => $attempts->currentPage(),
                'per_page' => $attempts->perPage(),
            ],
        ]);
    }
}
