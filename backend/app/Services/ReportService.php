<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\School;
use App\Models\Student;
use App\Models\AttendanceRecord;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /** Attendance summary for a school over a date range. */
    public function attendanceSummary(School $school, string $from, string $to, ?string $sectionId = null): array
    {
        $query = AttendanceRecord::query()
            ->whereHas('session', function ($q) use ($school, $from, $to, $sectionId) {
                $q->where('school_id', $school->id)
                  ->where('status', 'approved')
                  ->whereDate('date', '>=', $from)
                  ->whereDate('date', '<=', $to);
                if ($sectionId) $q->where('section_id', $sectionId);
            });

        $total = (clone $query)->count();
        $byStatus = (clone $query)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $present = (int) ($byStatus['present'] ?? 0);
        $late = (int) ($byStatus['late'] ?? 0);
        $attended = $present + $late;

        return [
            'period' => ['from' => $from, 'to' => $to],
            'section_id' => $sectionId,
            'total_records' => $total,
            'by_status' => $byStatus,
            'attended' => $attended,
            'attendance_rate' => $total > 0 ? round(($attended / $total) * 100, 2) : 0.0,
        ];
    }

    /** Financial summary: billed, paid, refunded, outstanding. */
    public function financeSummary(School $school, string $from, string $to): array
    {
        $invoices = Invoice::query()
            ->where('school_id', $school->id)
            ->where('status', '!=', 'void')
            ->whereDate('issued_date', '>=', $from)
            ->whereDate('issued_date', '<=', $to);

        $billed = (float) (clone $invoices)->sum('total');
        $discount = (float) (clone $invoices)->sum('discount_total');

        $payments = Payment::query()
            ->where('school_id', $school->id)
            ->where('status', 'verified')
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to);
        $paid = (float) $payments->sum('amount');

        $refunds = Refund::query()
            ->where('school_id', $school->id)
            ->where('status', 'completed')
            ->whereDate('completed_at', '>=', $from)
            ->whereDate('completed_at', '<=', $to);
        $refunded = (float) $refunds->sum('amount');

        return [
            'period' => ['from' => $from, 'to' => $to],
            'billed' => round($billed, 2),
            'discount' => round($discount, 2),
            'paid' => round($paid, 2),
            'refunded' => round($refunded, 2),
            'net_collected' => round($paid - $refunded, 2),
            'outstanding' => round(max($billed - $paid + $refunded, 0), 2),
        ];
    }

    /** Enrollment counts by grade level. */
    public function enrollmentSummary(School $school, ?string $academicYearId = null): array
    {
        $year = $academicYearId
            ? \App\Models\AcademicYear::find($academicYearId)
            : \App\Models\AcademicYear::where('school_id', $school->id)->where('is_current', true)->first();

        if (!$year) {
            return ['academic_year' => null, 'by_grade' => [], 'total_active' => 0];
        }

        $byGrade = DB::table('enrollments')
            ->join('sections', 'enrollments.section_id', '=', 'sections.id')
            ->join('grade_levels', 'sections.grade_level_id', '=', 'grade_levels.id')
            ->where('enrollments.school_id', $school->id)
            ->where('enrollments.academic_year_id', $year->id)
            ->where('enrollments.status', 'active')
            ->selectRaw('grade_levels.name as grade, COUNT(*) as count')
            ->groupBy('grade_levels.name', 'grade_levels.level')
            ->orderBy('grade_levels.level')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->grade => (int) $r->count])
            ->all();

        return [
            'academic_year' => ['id' => $year->id, 'name' => $year->name],
            'by_grade' => $byGrade,
            'total_active' => array_sum($byGrade),
        ];
    }
}
