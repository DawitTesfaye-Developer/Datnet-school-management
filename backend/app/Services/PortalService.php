<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\TimetableSlot;
use App\Models\User;
use Carbon\Carbon;

class PortalService
{
    /** Resolve the current student record for a student-role user. */
    public function currentStudent(User $user): ?Student
    {
        return Student::where('user_id', $user->id)->first();
    }

    /** Resolve all children linked to a parent-role user. */
    public function childrenOfParent(User $user)
    {
        $guardian = Guardian::where('user_id', $user->id)->first();
        if (!$guardian) return collect();

        return $guardian->students()
            ->with(['enrollments.section.gradeLevel', 'enrollments.academicYear'])
            ->get();
    }

    /** Verify a parent is linked to a specific student. */
    public function parentCanAccess(User $user, Student $student): bool
    {
        $guardian = Guardian::where('user_id', $user->id)->first();
        if (!$guardian) return false;
        return $guardian->students()->where('student_id', $student->id)->exists();
    }

    /** Full overview for one student — attendance, results, fees, assignments. */
    public function studentOverview(Student $student): array
    {
        $currentEnrollment = Enrollment::with(['section.gradeLevel', 'academicYear'])
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->latest('enrolled_at')
            ->first();

        // ── Attendance summary ─────────────────────────────────────────
        $attendance = $this->attendanceSummary($student->id);

        // ── Published report cards (latest 3) ──────────────────────────
        $reportCards = ReportCard::with(['term', 'entries.subject'])
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'term' => $c->term?->name,
                'average_score' => $c->average_score,
                'overall_grade' => $c->overall_grade,
                'rank_in_class' => $c->rank_in_class,
                'class_size' => $c->class_size,
                'attendance_percentage' => $c->attendance_percentage,
                'published_at' => $c->published_at?->toDateString(),
                'entries' => $c->entries->map(fn ($e) => [
                    'subject' => $e->subject?->name,
                    'weighted_score' => $e->weighted_score,
                    'letter_grade' => $e->letter_grade,
                    'remarks' => $e->remarks,
                ]),
            ]);

        // ── Fee summary ────────────────────────────────────────────────
        $fees = $this->feeSummary($student->id);

        // ── Pending assignments ────────────────────────────────────────
        $sectionIds = Enrollment::where('student_id', $student->id)
            ->where('status', 'active')
            ->pluck('section_id');

        $pendingAssignments = Assignment::with(['subject'])
            ->where('status', 'published')
            ->whereIn('section_id', $sectionIds)
            ->whereDoesntHave('submissions', function ($q) use ($student) {
                $q->where('student_id', $student->id);
            })
            ->where('due_at', '>=', now()->subDays(7)) // recently missed or upcoming
            ->orderBy('due_at')
            ->limit(10)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'subject' => $a->subject?->name,
                'due_at' => $a->due_at?->toIso8601String(),
                'is_overdue' => $a->due_at->isPast(),
                'max_score' => $a->max_score,
            ]);

        // ── Recent submitted assignments ───────────────────────────────
        $recentSubmissions = \App\Models\Submission::with(['assignment.subject'])
            ->where('student_id', $student->id)
            ->orderByDesc('submitted_at')
            ->limit(5)
            ->get()
            ->map(fn ($s) => [
                'assignment_id' => $s->assignment_id,
                'title' => $s->assignment?->title,
                'subject' => $s->assignment?->subject?->name,
                'submitted_at' => $s->submitted_at?->toIso8601String(),
                'status' => $s->status,
                'score' => $s->score,
                'max_score' => $s->assignment?->max_score,
            ]);

        // ── Timetable ──────────────────────────────────────────────────
        $timetable = $currentEnrollment
            ? TimetableSlot::with(['subject', 'teacher', 'classroom'])
                ->where('section_id', $currentEnrollment->section_id)
                ->orderBy('day_of_week')
                ->orderBy('start_time')
                ->get()
                ->map(fn ($s) => [
                    'day_of_week' => $s->day_of_week,
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'subject' => $s->subject?->name,
                    'teacher' => $s->teacher ? trim($s->teacher->first_name.' '.$s->teacher->last_name) : null,
                    'classroom' => $s->classroom?->name,
                ])
            : collect();

        return [
            'student' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'first_name' => $student->first_name,
                'last_name' => $student->last_name,
                'middle_name' => $student->middle_name,
                'full_name' => trim("{$student->first_name} {$student->middle_name} {$student->last_name}"),
                'date_of_birth' => $student->date_of_birth?->toDateString(),
                'gender' => $student->gender,
                'status' => $student->status,
            ],
            'enrollment' => $currentEnrollment ? [
                'grade' => $currentEnrollment->section?->gradeLevel?->name,
                'section' => $currentEnrollment->section?->name,
                'academic_year' => $currentEnrollment->academicYear?->name,
            ] : null,
            'attendance' => $attendance,
            'report_cards' => $reportCards,
            'fees' => $fees,
            'pending_assignments' => $pendingAssignments,
            'recent_submissions' => $recentSubmissions,
            'timetable' => $timetable,
        ];
    }

    private function attendanceSummary(string $studentId): array
    {
        $records = AttendanceRecord::query()
            ->where('student_id', $studentId)
            ->whereHas('session', fn ($q) => $q->where('status', 'approved'))
            ->with('session')
            ->orderByDesc('created_at')
            ->get();

        $total = $records->count();
        $byStatus = $records->groupBy('status')->map->count();

        $present = (int) ($byStatus['present'] ?? 0);
        $late = (int) ($byStatus['late'] ?? 0);
        $attended = $present + $late;
        $percentage = $total > 0 ? round(($attended / $total) * 100, 2) : 0.0;

        $recent = $records->take(15)->map(fn ($r) => [
            'date' => $r->session?->date?->toDateString(),
            'status' => $r->status,
            'remarks' => $r->remarks,
        ])->values()->all();

        return [
            'total_records' => $total,
            'present' => $present,
            'absent' => (int) ($byStatus['absent'] ?? 0),
            'late' => $late,
            'excused' => (int) ($byStatus['excused'] ?? 0),
            'attended' => $attended,
            'percentage' => $percentage,
            'recent' => $recent,
        ];
    }

    private function feeSummary(string $studentId): array
    {
        $invoices = Invoice::where('student_id', $studentId)->where('status', '!=', 'void');
        $billed = (float) (clone $invoices)->sum('total');

        $paid = (float) Payment::where('student_id', $studentId)->where('status', 'verified')->sum('amount');
        $refunded = (float) \App\Models\Refund::where('student_id', $studentId)->where('status', 'completed')->sum('amount');
        $netPaid = $paid - $refunded;
        $outstanding = max(0, $billed - $netPaid);

        $openInvoices = Invoice::where('student_id', $studentId)
            ->whereIn('status', ['sent', 'partial'])
            ->orderByDesc('due_date')
            ->limit(5)
            ->get()
            ->map(fn ($i) => [
                'id' => $i->id,
                'invoice_number' => $i->invoice_number,
                'total' => $i->total,
                'balance' => $i->balance,
                'due_date' => $i->due_date?->toDateString(),
                'status' => $i->status,
            ]);

        return [
            'total_billed' => round($billed, 2),
            'total_paid' => round($netPaid, 2),
            'total_refunded' => round($refunded, 2),
            'outstanding' => round($outstanding, 2),
            'open_invoices' => $openInvoices,
        ];
    }
}
