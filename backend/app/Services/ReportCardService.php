<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\ReportCard;
use App\Models\ReportCardEntry;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use DomainException;
use Illuminate\Support\Facades\DB;

class ReportCardService
{
    public function __construct(
        private AttendanceService $attendance,
        private GradingService $grading,
    ) {}

    /**
     * Compute weighted subject score for a student in a term.
     * Weights come from Exam.weight. Only uses published grades.
     *
     * @return array{weighted: float, max_possible: float, entries: array}
     */
    public function subjectBreakdown(Student $student, AcademicYear $year, ?Term $term, string $subjectId): array
    {
        $grades = Grade::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at')
            ->whereHas('examSubject', function ($q) use ($year, $term, $subjectId) {
                $q->where('subject_id', $subjectId)
                  ->whereHas('exam', function ($e) use ($year, $term) {
                      $e->where('academic_year_id', $year->id);
                      if ($term) {
                          $e->where('term_id', $term->id);
                      }
                      $e->where('status', 'published');
                  });
            })
            ->with('examSubject.exam')
            ->get();

        if ($grades->isEmpty()) {
            return ['weighted' => 0.0, 'max_possible' => 0.0, 'entries' => []];
        }

        $weightSum = 0.0;
        $weightedTotal = 0.0;
        $entries = [];

        foreach ($grades as $grade) {
            $exam = $grade->examSubject->exam;
            $weight = (float) $exam->weight;
            $max = (float) $grade->examSubject->max_score;

            if ($weight <= 0 || $max <= 0) continue;

            $percentage = $grade->is_absent || $grade->score === null
                ? 0.0
                : (float) $grade->score / $max * 100;

            $weightedTotal += $percentage * $weight;
            $weightSum += $weight;

            $entries[] = [
                'exam' => $exam->name,
                'type' => $exam->type,
                'weight' => $weight,
                'score' => $grade->score,
                'max_score' => $max,
                'percentage' => round($percentage, 2),
                'is_absent' => $grade->is_absent,
            ];
        }

        $weighted = $weightSum > 0 ? round($weightedTotal / $weightSum, 2) : 0.0;

        return ['weighted' => $weighted, 'max_possible' => 100.0, 'entries' => $entries];
    }

    /**
     * Generate (or regenerate) a report card for one student/term.
     */
    public function generateForStudent(Student $student, AcademicYear $year, ?Term $term, int $actorId): ReportCard
    {
        // Determine the student's section for the given year.
        $enrollment = $student->enrollments()
            ->where('academic_year_id', $year->id)
            ->where('status', 'active')
            ->first();
        $sectionId = $enrollment?->section_id;

        // Collect the subjects that appear in the student's published grades for this term.
        $subjectIds = Grade::query()
            ->where('student_id', $student->id)
            ->whereNotNull('published_at')
            ->whereHas('examSubject', function ($q) use ($year, $term) {
                $q->whereHas('exam', function ($e) use ($year, $term) {
                    $e->where('academic_year_id', $year->id)
                      ->where('status', 'published');
                    if ($term) $e->where('term_id', $term->id);
                });
            })
            ->with('examSubject')
            ->get()
            ->pluck('examSubject.subject_id')
            ->unique()
            ->values();

        if ($subjectIds->isEmpty()) {
            throw new DomainException('No published grades found for this student and term.');
        }

        $scale = GradingScale::where('is_active', true)->with('items')->first();

        return DB::transaction(function () use ($student, $year, $term, $sectionId, $subjectIds, $scale, $actorId) {
            $entries = [];
            $sumScores = 0.0;
            $count = 0;
            $gpaSum = 0.0;
            $gpaCount = 0;

            foreach ($subjectIds as $subjectId) {
                $b = $this->subjectBreakdown($student, $year, $term, $subjectId);
                if ($b['max_possible'] <= 0) continue;

                $letter = null;
                $gpa = null;
                if ($scale) {
                    $item = $scale->itemForScore($b['weighted']);
                    $letter = $item?->grade;
                    $gpa = $item?->gpa_points;
                }

                $entries[] = [
                    'subject_id' => $subjectId,
                    'weighted_score' => $b['weighted'],
                    'max_possible' => 100.0,
                    'letter_grade' => $letter,
                    'gpa_points' => $gpa,
                ];

                $sumScores += $b['weighted'];
                $count++;
                if ($gpa !== null) {
                    $gpaSum += (float) $gpa;
                    $gpaCount++;
                }
            }

            $average = $count > 0 ? round($sumScores / $count, 2) : 0.0;
            $overallGrade = null;
            if ($scale) {
                $overallGrade = $scale->itemForScore($average)?->grade;
            }
            $gpaAvg = $gpaCount > 0 ? round($gpaSum / $gpaCount, 2) : null;

            // Attendance percentage for the term.
            $from = $term?->start_date?->toDateString();
            $to = $term?->end_date?->toDateString();
            $attendance = $this->attendance->studentSummary($student->id, $from, $to);
            $attendancePct = $attendance['percentage'];

            $card = ReportCard::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $year->id,
                    'term_id' => $term?->id,
                ],
                [
                    'school_id' => $student->school_id,
                    'section_id' => $sectionId,
                    'total_weighted_score' => round($sumScores, 2),
                    'average_score' => $average,
                    'overall_grade' => $overallGrade,
                    'gpa_points' => $gpaAvg,
                    'attendance_percentage' => $attendancePct,
                    'status' => 'draft',
                    'generated_by' => $actorId,
                ]
            );

            // Replace entries.
            $card->entries()->delete();
            foreach ($entries as $entry) {
                $card->entries()->create($entry);
            }

            AuditLogger::log('report_card.generated', $card);

            return $card->fresh(['entries.subject']);
        });
    }

    /**
     * Generate for every student in a section, then compute rankings.
     */
    public function generateForSection(Section $section, AcademicYear $year, ?Term $term, int $actorId): array
    {
        $students = Student::query()
            ->whereHas('enrollments', function ($q) use ($section, $year) {
                $q->where('section_id', $section->id)
                  ->where('academic_year_id', $year->id)
                  ->where('status', 'active');
            })
            ->get();

        $cards = [];
        foreach ($students as $student) {
            try {
                $cards[] = $this->generateForStudent($student, $year, $term, $actorId);
            } catch (DomainException $e) {
                // Skip students with no published grades.
                continue;
            }
        }

        $this->rankCards($cards, $section, $year, $term);

        return $cards;
    }

    /**
     * Rank the given cards within their section by average_score.
     */
    protected function rankCards(array $cards, Section $section, AcademicYear $year, ?Term $term): void
    {
        if (empty($cards)) return;

        $sorted = collect($cards)->sortByDesc('average_score')->values();
        $size = $sorted->count();

        foreach ($sorted as $index => $card) {
            $card->update([
                'rank_in_class' => $index + 1,
                'class_size' => $size,
            ]);
        }
    }

    /**
     * Publish all draft report cards for a section/year/term.
     */
    public function publishForSection(Section $section, AcademicYear $year, ?Term $term, int $publisherId): int
    {
        $cards = ReportCard::query()
            ->where('section_id', $section->id)
            ->where('academic_year_id', $year->id)
            ->when($term, fn ($q) => $q->where('term_id', $term->id))
            ->where('status', 'draft')
            ->get();

        DB::transaction(function () use ($cards) {
            foreach ($cards as $card) {
                $card->update([
                    'status' => 'published',
                    'published_at' => now(),
                ]);
                AuditLogger::log('report_card.published', $card);
            }
        });

        return $cards->count();
    }

    /**
     * Promotion eligibility for a student: all published report cards passed.
     * Returns ['eligible' => bool, 'average' => float, 'failed_subjects' => [...]].
     */
    public function promotionEligibility(Student $student, AcademicYear $year, float $passMark = 50.0): array
    {
        $cards = ReportCard::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $year->id)
            ->where('status', 'published')
            ->with('entries.subject')
            ->get();

        if ($cards->isEmpty()) {
            return ['eligible' => false, 'average' => 0.0, 'failed_subjects' => [], 'reason' => 'No published report cards.'];
        }

        $failed = [];
        $averages = [];

        foreach ($cards as $card) {
            $averages[] = (float) $card->average_score;
            foreach ($card->entries as $entry) {
                if ((float) $entry->weighted_score < $passMark) {
                    $failed[] = [
                        'subject' => $entry->subject?->name,
                        'score' => (float) $entry->weighted_score,
                        'term' => $card->term?->name,
                    ];
                }
            }
        }

        $avg = round(array_sum($averages) / count($averages), 2);

        return [
            'eligible' => empty($failed) && $avg >= $passMark,
            'average' => $avg,
            'failed_subjects' => $failed,
            'term_count' => count($averages),
        ];
    }
}
