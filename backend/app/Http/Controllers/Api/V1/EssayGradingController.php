<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamSubject;
use App\Services\ExamAttemptService;
use App\Services\NotificationDispatcher;
use DomainException;
use Illuminate\Http\Request;

class EssayGradingController extends Controller
{
    public function __construct(private ExamAttemptService $service) {}

    /** Pending essays for an exam_subject — quick grading queue. */
    public function pending(string $examSubjectId)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('grade.review'), 403);

        $answers = ExamAnswer::query()
            ->whereHas('question', fn ($q) => $q->where('question_type', 'essay'))
            ->whereHas('attempt', fn ($q) => $q->where('exam_subject_id', $subject->id))
            ->whereNull('marks_awarded')
            ->with(['question', 'attempt.student', 'attempt'])
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'data' => $answers->map(fn ($a) => [
                'answer_id' => $a->id,
                'attempt_id' => $a->exam_attempt_id,
                'student' => [
                    'id' => $a->attempt->student->id,
                    'full_name' => trim("{$a->attempt->student->first_name} {$a->attempt->student->middle_name} {$a->attempt->student->last_name}"),
                    'student_number' => $a->attempt->student->student_number,
                ],
                'question' => [
                    'id' => $a->question->id,
                    'text' => $a->question->question_text,
                    'max_marks' => (float) $a->question->marks,
                    'model_answer' => $a->question->correct_answer,
                ],
                'answer_text' => $a->answer_text,
                'submitted_at' => $a->attempt->submitted_at?->toIso8601String(),
                'attempt_status' => $a->attempt->status,
            ]),
        ]);
    }

    /** Grade a single essay answer. */
    public function grade(string $answerId, Request $request)
    {
        abort_unless(auth()->user()->hasPermissionTo('grade.review'), 403);

        $request->validate([
            'marks_awarded' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ]);

        $answer = ExamAnswer::with(['question', 'attempt'])->findOrFail($answerId);

        try {
            $answer = $this->service->gradeEssayAnswer(
                $answer,
                (float) $request->input('marks_awarded'),
                $request->input('feedback'),
                $request->user()->id,
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        // Notify the student
        try {
            app(NotificationDispatcher::class)->onEssayGraded($answer);
        } catch (\Throwable $e) { /* non-blocking */ }

        return response()->json([
            'data' => [
                'answer_id' => $answer->id,
                'marks_awarded' => $answer->marks_awarded,
                'is_correct' => $answer->is_correct,
                'grader_feedback' => $answer->grader_feedback,
                'graded_at' => $answer->graded_at?->toIso8601String(),
                'attempt' => [
                    'id' => $answer->attempt->id,
                    'status' => $answer->attempt->fresh()->status,
                    'percentage' => $answer->attempt->fresh()->percentage,
                ],
            ],
        ]);
    }

    /** Full attempt detail with per-question view — teacher view. */
    public function attemptDetail(string $attemptId)
    {
        abort_unless(auth()->user()->hasPermissionTo('grade.review'), 403);

        $attempt = ExamAttempt::with([
            'student',
            'examSubject.subject',
            'examSubject.exam',
            'examSubject.questions',
            'answers.question',
            'answers.grader',
        ])->findOrFail($attemptId);

        $answersByQuestion = $attempt->answers->keyBy('exam_question_id');

        return response()->json([
            'data' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'mode' => $attempt->mode,
                'started_at' => $attempt->started_at?->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'duration_seconds' => $attempt->duration_seconds,
                'total_marks' => $attempt->total_marks,
                'obtained_marks' => $attempt->obtained_marks,
                'percentage' => $attempt->percentage,
                'violations_count' => $attempt->violations_count,
                'student' => [
                    'id' => $attempt->student->id,
                    'full_name' => trim("{$attempt->student->first_name} {$attempt->student->middle_name} {$attempt->student->last_name}"),
                    'student_number' => $attempt->student->student_number,
                ],
                'exam' => [
                    'name' => $attempt->examSubject->exam->name,
                    'subject' => $attempt->examSubject->subject->name,
                ],
                'questions' => $attempt->examSubject->questions->map(function ($q) use ($answersByQuestion) {
                    $a = $answersByQuestion->get($q->id);
                    return [
                        'question_id' => $q->id,
                        'question_text' => $q->question_text,
                        'question_type' => $q->question_type,
                        'marks_max' => (float) $q->marks,
                        'options' => $q->options,
                        'correct_answer' => $q->correct_answer,
                        'explanation' => $q->explanation,
                        'answer_id' => $a?->id,
                        'answer_text' => $a?->answer_text,
                        'is_correct' => $a?->is_correct,
                        'marks_awarded' => $a?->marks_awarded,
                        'grader_feedback' => $a?->grader_feedback,
                        'grader' => $a?->grader ? [
                            'id' => $a->grader->id,
                            'name' => $a->grader->name,
                        ] : null,
                        'graded_at' => $a?->graded_at?->toIso8601String(),
                        'time_spent_seconds' => $a?->time_spent_seconds,
                        'confidence' => $a?->confidence,
                        'is_flagged' => $a?->is_flagged,
                    ];
                })->values(),
            ],
        ]);
    }

    /** Class-wide analytics for an exam_subject. */
    public function classSummary(string $examSubjectId)
    {
        abort_unless(auth()->user()->hasPermissionTo('grade.review'), 403);

        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);

        return response()->json([
            'data' => $this->service->classSummary($subject),
        ]);
    }
}
