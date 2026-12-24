<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Student;
use Carbon\Carbon;

class ExamStatsService
{
    /** Compute personal stats: totals, streaks, per-subject breakdown. */
    public function forStudent(Student $student): array
    {
        $attempts = ExamAttempt::query()
            ->with(['examSubject.subject', 'examSubject.exam'])
            ->where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'graded'])
            ->orderBy('submitted_at')
            ->get();

        if ($attempts->isEmpty()) {
            return [
                'totals' => [
                    'attempts' => 0, 'passed' => 0, 'failed' => 0,
                    'average_percentage' => null, 'best_percentage' => null,
                    'total_time_seconds' => 0, 'practice_count' => 0, 'exam_count' => 0,
                ],
                'streak' => ['current' => 0, 'best' => 0],
                'by_subject' => [],
                'recent' => [],
            ];
        }

        $graded = $attempts->filter(fn ($a) => $a->percentage !== null);
        $passedCount = $graded->filter(fn ($a) => (float) $a->percentage >= 50)->count();
        $failedCount = $graded->count() - $passedCount;

        // Streaks — consecutive days with at least one attempt
        $dates = $attempts
            ->map(fn ($a) => $a->submitted_at?->toDateString())
            ->filter()
            ->unique()
            ->sort()
            ->values();

        [$currentStreak, $bestStreak] = $this->computeStreaks($dates->all());

        // Per-subject breakdown
        $bySubject = $graded
            ->groupBy(fn ($a) => $a->examSubject?->subject?->name ?? 'Unknown')
            ->map(function ($subjectAttempts) {
                $percents = $subjectAttempts->pluck('percentage')->map(fn ($p) => (float) $p);
                $best = $percents->max();
                $avg = round($percents->avg(), 2);
                return [
                    'attempts' => $subjectAttempts->count(),
                    'best' => $best,
                    'average' => $avg,
                    'passed' => $percents->filter(fn ($p) => $p >= 50)->count(),
                ];
            })
            ->sortByDesc('attempts')
            ->all();

        // Recent 10
        $recent = $attempts
            ->sortByDesc('submitted_at')
            ->take(10)
            ->map(fn ($a) => [
                'attempt_id' => $a->id,
                'exam' => $a->examSubject->exam->name,
                'subject' => $a->examSubject->subject->name,
                'mode' => $a->mode,
                'percentage' => $a->percentage,
                'submitted_at' => $a->submitted_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'totals' => [
                'attempts' => $attempts->count(),
                'passed' => $passedCount,
                'failed' => $failedCount,
                'average_percentage' => $graded->count() > 0 ? round($graded->avg('percentage'), 2) : null,
                'best_percentage' => $graded->count() > 0 ? (float) $graded->max('percentage') : null,
                'total_time_seconds' => (int) $attempts->sum('duration_seconds'),
                'practice_count' => $attempts->where('mode', 'practice')->count(),
                'exam_count' => $attempts->where('mode', 'exam')->count(),
            ],
            'streak' => ['current' => $currentStreak, 'best' => $bestStreak],
            'by_subject' => $bySubject,
            'recent' => $recent,
        ];
    }

    /** Returns [currentStreak, bestStreak] from sorted unique dates. */
    private function computeStreaks(array $dates): array
    {
        if (empty($dates)) return [0, 0];

        $best = 1;
        $run = 1;
        for ($i = 1; $i < count($dates); $i++) {
            $diff = Carbon::parse($dates[$i])->diffInDays(Carbon::parse($dates[$i - 1]));
            if ($diff === 1) {
                $run++;
                $best = max($best, $run);
            } else {
                $run = 1;
            }
        }

        // Current streak — count back from today or yesterday
        $today = Carbon::today();
        $lastDate = Carbon::parse($dates[count($dates) - 1]);
        $current = 0;
        if ($lastDate->equalTo($today) || $lastDate->equalTo($today->copy()->subDay())) {
            $current = 1;
            for ($i = count($dates) - 2; $i >= 0; $i--) {
                $prev = Carbon::parse($dates[$i]);
                $next = Carbon::parse($dates[$i + 1]);
                if ($next->diffInDays($prev) === 1) $current++;
                else break;
            }
        }

        return [$current, $best];
    }


    /**
     * Identify subjects where the student is underperforming, ranked by
     * urgency (average distance below the pass mark).
     */
    public function weaknesses(Student $student, float $passMark = 50.0): array
    {
        $attempts = ExamAttempt::query()
            ->with(['examSubject.subject'])
            ->where('student_id', $student->id)
            ->whereIn('status', ['submitted', 'graded'])
            ->whereNotNull('percentage')
            ->get();

        if ($attempts->isEmpty()) {
            return ['weaknesses' => [], 'pass_mark' => $passMark];
        }

        $bySubject = $attempts
            ->groupBy(fn ($a) => $a->examSubject?->subject?->id ?? 'unknown')
            ->map(function ($group) use ($passMark) {
                $first = $group->first();
                $averages = $group->pluck('percentage')->map(fn ($p) => (float) $p);
                $avg = round($averages->avg(), 2);
                $best = $averages->max();
                $trend = null;
                if ($group->count() >= 2) {
                    $sorted = $group->sortBy('submitted_at')->values();
                    $firstAttempt = (float) $sorted->first()->percentage;
                    $lastAttempt = (float) $sorted->last()->percentage;
                    $trend = round($lastAttempt - $firstAttempt, 2);
                }
                $attemptsNeeded = 0;
                $gap = $passMark - $avg;
                if ($gap > 0) {
                    // Estimate attempts needed to close the gap assuming linear improvement
                    $attemptsNeeded = (int) ceil($gap / 5) + 2;
                }

                return [
                    'subject_id' => $first->examSubject->subject->id,
                    'subject_name' => $first->examSubject->subject->name,
                    'attempts' => $group->count(),
                    'average' => $avg,
                    'best' => $best,
                    'gap_to_pass' => round($gap, 2),
                    'trend' => $trend,
                    'attempts_needed' => $attemptsNeeded,
                    'status' => $avg >= $passMark ? 'passing' : ($gap <= 10 ? 'close' : 'struggling'),
                ];
            })
            ->filter(fn ($row) => $row['status'] !== 'passing')
            ->sortByDesc('gap_to_pass')
            ->values()
            ->all();

        return ['weaknesses' => $bySubject, 'pass_mark' => $passMark];
    }

}
