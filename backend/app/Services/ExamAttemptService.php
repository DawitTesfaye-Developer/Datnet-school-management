<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\ExamSubject;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class ExamAttemptService
{
    public function start(ExamSubject $subject, Student $student, string $mode = 'exam', ?string $deviceInfo = null): ExamAttempt
    {
        $existing = ExamAttempt::where('exam_subject_id', $subject->id)
            ->where('student_id', $student->id)
            ->where('status', 'in_progress')
            ->first();
        if ($existing) return $existing;

        $exam = $subject->exam;
        if (!$exam->isActive() && !$exam->isPublished()) {
            throw new DomainException('This exam is not currently active.');
        }

        // ── Session window enforcement (exam mode only) ──────────────────
        if ($mode === 'exam') {
            $liveSession = \App\Models\ExamSession::where('exam_subject_id', $subject->id)
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('starts_at')
                ->first();

            if ($liveSession) {
                $state = $liveSession->state;
                if ($state === 'scheduled') {
                    throw new DomainException(
                        'This exam opens at '.$liveSession->starts_at->format('H:i').'. Please wait for the session to start.'
                    );
                }
                if ($state === 'ended') {
                    throw new DomainException(
                        'This exam session has ended ('.$liveSession->ends_at->format('H:i').').'
                    );
                }
                // Live — good
            }
        }

        // Practice mode is open to any student in the same school + grade
        // Exam mode requires active enrollment in the grade
        $isEnrolled = $student->enrollments()
            ->where('status', 'active')
            ->whereHas('section', fn ($q) => $q->where('grade_level_id', $subject->grade_level_id))
            ->exists();

        if ($mode === 'exam') {
            if (!$isEnrolled) {
                throw new DomainException('You are not enrolled in this exam.');
            }
            $alreadySubmitted = ExamAttempt::where('exam_subject_id', $subject->id)
                ->where('student_id', $student->id)
                ->where('mode', 'exam')
                ->whereIn('status', ['submitted', 'graded'])
                ->exists();
            if ($alreadySubmitted) {
                throw new DomainException('You have already completed this exam.');
            }
        } else {
            if (!$isEnrolled) {
                throw new DomainException('You are not enrolled in this grade.');
            }
        }

        $totalMarks = (float) $subject->questions()->sum('marks');

        return ExamAttempt::create([
            'school_id' => $student->school_id,
            'exam_subject_id' => $subject->id,
            'student_id' => $student->id,
            'started_at' => now(),
            'total_marks' => $totalMarks,
            'status' => 'in_progress',
            'mode' => $mode,
            'device_info' => $deviceInfo,
            'ip_address' => request()->ip(),
        ]);
    }

    public function saveAnswer(
        ExamAttempt $attempt,
        string $questionId,
        ?string $answerText,
        array $meta = [],
    ): ExamAnswer {
        if (!$attempt->isInProgress()) {
            throw new DomainException('This attempt has already been submitted.');
        }

        $question = ExamQuestion::where('exam_subject_id', $attempt->exam_subject_id)
            ->findOrFail($questionId);

        $data = [
            'answer_text' => $answerText,
            'answered_at' => now(),
        ];

        // Optional metadata (all optional — saves answers even if client omits)
        if (array_key_exists('is_flagged', $meta)) {
            $data['is_flagged'] = (bool) $meta['is_flagged'];
        }
        if (array_key_exists('time_spent_seconds', $meta)) {
            $data['time_spent_seconds'] = $meta['time_spent_seconds'];
        }
        if (array_key_exists('confidence', $meta)) {
            $data['confidence'] = in_array($meta['confidence'], ['low', 'medium', 'high'], true)
                ? $meta['confidence']
                : null;
        }

        $answer = ExamAnswer::updateOrCreate(
            ['exam_attempt_id' => $attempt->id, 'exam_question_id' => $question->id],
            $data,
        );

        // Practice mode: instant feedback
        if ($attempt->isPractice()) {
            [$isCorrect, $marks] = $question->gradeAnswer($answerText);
            $answer->update(['is_correct' => $isCorrect, 'marks_awarded' => $marks]);
        }

        return $answer;
    }

    public function submit(ExamAttempt $attempt): ExamAttempt
    {
        if (!$attempt->isInProgress()) {
            throw new DomainException('This attempt has already been submitted.');
        }

        return DB::transaction(function () use ($attempt) {
            $questions = ExamQuestion::where('exam_subject_id', $attempt->exam_subject_id)->get();
            $answers = ExamAnswer::where('exam_attempt_id', $attempt->id)->get()->keyBy('exam_question_id');

            $obtained = 0.0;
            $needsManualGrading = false;

            foreach ($questions as $q) {
                $answer = $answers->get($q->id);
                [$isCorrect, $marks] = $q->gradeAnswer($answer?->answer_text);

                if ($isCorrect === null) {
                    $needsManualGrading = true;
                } else {
                    $obtained += (float) ($marks ?? 0);
                }

                if ($answer) {
                    $answer->update(['is_correct' => $isCorrect, 'marks_awarded' => $marks]);
                }
            }

            $percentage = $attempt->total_marks > 0
                ? round(($obtained / $attempt->total_marks) * 100, 2)
                : 0;

            $attempt->update([
                'submitted_at' => now(),
                'duration_seconds' => (int) now()->diffInSeconds($attempt->started_at),
                'obtained_marks' => $needsManualGrading ? null : round($obtained, 2),
                'percentage' => $needsManualGrading ? null : $percentage,
                'status' => $needsManualGrading ? 'submitted' : 'graded',
            ]);

            AuditLogger::log('exam.attempt.submitted', $attempt, [
                'mode' => $attempt->mode,
                'score' => $percentage,
                'violations' => $attempt->violations_count,
            ]);

            return $attempt->fresh(['answers']);
        });
    }

    public function result(ExamAttempt $attempt): array
    {
        $attempt->load(['examSubject.subject', 'examSubject.exam', 'answers.question']);

        return [
            'attempt_id' => $attempt->id,
            'mode' => $attempt->mode,
            'exam' => [
                'name' => $attempt->examSubject->exam->name,
                'subject' => $attempt->examSubject->subject->name,
                'max_score' => $attempt->examSubject->max_score,
            ],
            'status' => $attempt->status,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'duration_seconds' => $attempt->duration_seconds,
            'total_marks' => $attempt->total_marks,
            'obtained_marks' => $attempt->obtained_marks,
            'percentage' => $attempt->percentage,
            'violations_count' => $attempt->violations_count,
            'questions' => $attempt->answers->map(fn ($a) => [
                'question_id' => $a->exam_question_id,
                'question_text' => $a->question->question_text,
                'question_type' => $a->question->question_type,
                'your_answer' => $a->answer_text,
                'correct_answer' => $attempt->isSubmitted() ? $a->question->correct_answer : null,
                'is_correct' => $attempt->isSubmitted() ? $a->is_correct : null,
                'marks_awarded' => $attempt->isSubmitted() ? $a->marks_awarded : null,
                'marks_total' => $a->question->marks,
                'time_spent_seconds' => $a->time_spent_seconds,
                'confidence' => $a->confidence,
            ])->values()->all(),
        ];
    }


    /**
     * Grade a single essay answer. Recomputes the attempt total and
     * flips status to 'graded' when all essays have marks.
     */
    public function gradeEssayAnswer(
        ExamAnswer $answer,
        float $marksAwarded,
        ?string $feedback,
        int $graderId,
    ): ExamAnswer {
        $question = $answer->question;
        if ($question->question_type !== 'essay') {
            throw new DomainException('Only essay answers can be graded manually.');
        }
        if ($marksAwarded < 0 || $marksAwarded > (float) $question->marks) {
            throw new DomainException(
                "Marks must be between 0 and {$question->marks}."
            );
        }

        return DB::transaction(function () use ($answer, $marksAwarded, $feedback, $graderId) {
            $answer->update([
                'marks_awarded' => $marksAwarded,
                'is_correct' => $marksAwarded >= ((float) $question->marks / 2),
                'grader_feedback' => $feedback,
                'graded_by' => $graderId,
                'graded_at' => now(),
            ]);

            $this->recalculateAttempt($answer->attempt);

            AuditLogger::log('exam.essay.graded', $answer, [
                'marks' => $marksAwarded,
                'max' => (float) $question->marks,
            ]);

            return $answer->fresh(['question', 'grader']);
        });
    }

    /**
     * Recompute obtained_marks, percentage, and status from current answers.
     * Attempt becomes 'graded' once every essay has marks_awarded set.
     */
    private function recalculateAttempt(ExamAttempt $attempt): void
    {
        $answers = $attempt->answers()->with('question')->get();
        $obtained = 0.0;
        $hasPendingEssay = false;

        foreach ($answers as $a) {
            if ($a->marks_awarded !== null) {
                $obtained += (float) $a->marks_awarded;
            } elseif ($a->question->question_type === 'essay') {
                $hasPendingEssay = true;
            } else {
                // Non-essay answer with no marks — auto-gradable but empty; counts as 0
            }
        }

        $percentage = $attempt->total_marks > 0
            ? round(($obtained / (float) $attempt->total_marks) * 100, 2)
            : 0;

        $attempt->update([
            'obtained_marks' => $hasPendingEssay ? null : round($obtained, 2),
            'percentage' => $hasPendingEssay ? null : $percentage,
            'status' => $hasPendingEssay ? 'submitted' : 'graded',
        ]);
    }

    /**
     * Class-wide aggregate stats for an exam_subject.
     */
    public function classSummary(ExamSubject $subject): array
    {
        $attempts = ExamAttempt::query()
            ->where('exam_subject_id', $subject->id)
            ->where('mode', 'exam')
            ->whereIn('status', ['submitted', 'graded'])
            ->get();

        if ($attempts->isEmpty()) {
            return [
                'total_attempts' => 0,
                'graded_count' => 0,
                'pending_count' => 0,
                'average' => null,
                'pass_rate' => null,
                'highest' => null,
                'lowest' => null,
                'distribution' => [],
            ];
        }

        $graded = $attempts->where('status', 'graded')->whereNotNull('percentage');
        $percents = $graded->pluck('percentage')->map(fn ($p) => (float) $p);

        // Score distribution in 10-point buckets
        $buckets = array_fill(0, 10, 0);
        foreach ($percents as $p) {
            $bucket = min(9, (int) floor($p / 10));
            $buckets[$bucket]++;
        }
        $distribution = [];
        for ($i = 0; $i < 10; $i++) {
            $distribution[] = [
                'range' => sprintf('%d–%d', $i * 10, ($i + 1) * 10 - 1),
                'count' => $buckets[$i],
            ];
        }

        return [
            'total_attempts' => $attempts->count(),
            'graded_count' => $graded->count(),
            'pending_count' => $attempts->where('status', 'submitted')->count(),
            'average' => $percents->count() > 0 ? round($percents->avg(), 2) : null,
            'pass_rate' => $percents->count() > 0
                ? round(($percents->filter(fn ($p) => $p >= 50)->count() / $percents->count()) * 100, 2)
                : null,
            'highest' => $percents->count() > 0 ? $percents->max() : null,
            'lowest' => $percents->count() > 0 ? $percents->min() : null,
            'distribution' => $distribution,
        ];
    }

}
