<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamSubject;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class GradingService
{
    /**
     * Enter/update scores for a batch of students for a single exam_subject.
     * Only allowed while the exam is active and the subject hasn't been submitted.
     */
    public function bulkEnter(ExamSubject $subject, array $rows, int $userId): array
    {
        $exam = $subject->exam;
        if (! $exam->isActive()) {
            throw new DomainException('Grades can only be entered while the exam is active.');
        }

        $existing = $subject->grades()->get()->keyBy('student_id');
        foreach ($existing as $g) {
            if ($g->isSubmitted()) {
                throw new DomainException('Grades for this subject have been submitted and cannot be edited.');
            }
        }

        return DB::transaction(function () use ($subject, $rows, $userId) {
            $saved = [];
            foreach ($rows as $row) {
                $score = $row['score'] ?? null;
                if ($score !== null && $score > (float) $subject->max_score) {
                    throw new DomainException("Score {$score} exceeds max {$subject->max_score}.");
                }

                $grade = Grade::updateOrCreate(
                    ['exam_subject_id' => $subject->id, 'student_id' => $row['student_id']],
                    [
                        'score' => $row['is_absent'] ?? false ? null : $score,
                        'is_absent' => $row['is_absent'] ?? false,
                        'remarks' => $row['remarks'] ?? null,
                        'entered_by' => $userId,
                        'entered_at' => now(),
                    ]
                );
                $saved[] = $grade;
            }

            AuditLogger::log('grades.bulk_entered', $subject, [
                'count' => count($saved),
            ]);

            return $saved;
        });
    }

    public function submitSubject(ExamSubject $subject, int $userId): ExamSubject
    {
        $exam = $subject->exam;
        if (! $exam->isActive()) {
            throw new DomainException('Only active exams can have grades submitted.');
        }

        $grades = $subject->grades()->get();
        if ($grades->isEmpty()) {
            throw new DomainException('No grades to submit.');
        }
        if ($grades->every(fn ($g) => $g->isSubmitted())) {
            throw new DomainException('Grades are already submitted.');
        }

        DB::transaction(function () use ($subject, $userId) {
            $subject->grades()->update([
                'submitted_by' => $userId,
                'submitted_at' => now(),
            ]);
            AuditLogger::log('grades.submitted', $subject, [
                'count' => $subject->grades()->count(),
            ]);
        });

        return $subject->fresh('grades');
    }

    public function reviewSubject(ExamSubject $subject, int $reviewerId): ExamSubject
    {
        $grades = $subject->grades()->get();
        if ($grades->isEmpty() || $grades->some(fn ($g) => ! $g->isSubmitted())) {
            throw new DomainException('All grades must be submitted before review.');
        }

        DB::transaction(function () use ($subject, $reviewerId) {
            $subject->grades()->update([
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);
            AuditLogger::log('grades.reviewed', $subject);
        });

        return $subject->fresh('grades');
    }

    public function publishExam(Exam $exam, int $publisherId): Exam
    {
        if (! $exam->isActive()) {
            throw new DomainException('Only active exams can be published.');
        }

        $subjects = $exam->subjects()->with('grades')->get();
        if ($subjects->isEmpty()) {
            throw new DomainException('Cannot publish an exam with no subjects.');
        }

        foreach ($subjects as $subject) {
            if ($subject->grades->isEmpty()) {
                throw new DomainException("Subject {$subject->subject?->name} has no grades.");
            }
            if ($subject->grades->some(fn ($g) => ! $g->isReviewed())) {
                throw new DomainException("Subject {$subject->subject?->name} has unreviewed grades.");
            }
        }

        DB::transaction(function () use ($exam, $subjects) {
            foreach ($subjects as $subject) {
                $subject->grades()->update(['published_at' => now()]);
            }
            $exam->update([
                'status' => 'published',
                'published_at' => now(),
            ]);
            AuditLogger::log('exam.published', $exam);
        });

        return $exam->fresh('subjects.grades');
    }

    /**
     * Correct a published grade. Logs old/new to audit for history.
     */
    public function correctGrade(Grade $grade, float $newScore, string $reason, int $actorId): Grade
    {
        $subject = $grade->examSubject;
        if ($newScore > (float) $subject->max_score) {
            throw new DomainException("Score {$newScore} exceeds max {$subject->max_score}.");
        }

        $old = $grade->score;

        DB::transaction(function () use ($grade, $newScore, $reason, $actorId, $old) {
            $grade->update([
                'score' => $newScore,
                'entered_by' => $actorId,
                'entered_at' => now(),
            ]);

            AuditLogger::log('grade.corrected', $grade, [
                'old_score' => $old,
                'new_score' => $newScore,
                'reason' => $reason,
                'actor_id' => $actorId,
            ]);
        });

        return $grade->fresh();
    }

    /**
     * Weighted percentage for a single score.
     * For a subject with max_score=100, score=85 → 85.00.
     */
    public function percentage(?float $score, float $maxScore): ?float
    {
        if ($score === null || $maxScore <= 0) return null;
        return round(($score / $maxScore) * 100, 2);
    }

    /**
     * Look up the letter grade for a percentage using the active scale.
     */
    public function letterForPercentage(float $percentage): ?string
    {
        $scale = GradingScale::where('is_active', true)->with('items')->first();
        if (! $scale) return null;

        $item = $scale->itemForScore($percentage);
        return $item?->grade;
    }
}