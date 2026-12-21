<?php

namespace App\Services;

use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use DomainException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Create a session if none exists for the (section, date, period, subject) combination.
     * Returns the existing session if one is already there (idempotent).
     */
    public function findOrCreateSession(array $data, int $takenBy): AttendanceSession
    {
        $existing = AttendanceSession::query()
            ->where('section_id', $data['section_id'])
            ->whereDate('date', $data['date'])
            ->where('session_type', $data['session_type'])
            ->when($data['session_type'] === 'period', function ($q) use ($data) {
                $q->where('period', $data['period'] ?? null)
                  ->where('subject_id', $data['subject_id'] ?? null);
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        $session = AttendanceSession::create($data + [
            'school_id' => $data['school_id'],
            'taken_by' => $takenBy,
            'status' => 'draft',
        ]);

        AuditLogger::log('attendance.session.created', $session);

        return $session;
    }

    /**
     * Bulk upsert records for a draft session.
     *
     * @param  array<int, array{student_id: string, status: string, remarks?: ?string}>  $records
     */
    public function saveRecords(AttendanceSession $session, array $records): AttendanceSession
    {
        if (! $session->isEditable()) {
            throw new DomainException('Attendance can only be edited while in draft.');
        }

        DB::transaction(function () use ($session, $records) {
            foreach ($records as $row) {
                AttendanceRecord::updateOrCreate(
                    [
                        'attendance_session_id' => $session->id,
                        'student_id' => $row['student_id'],
                    ],
                    [
                        'status' => $row['status'],
                        'remarks' => $row['remarks'] ?? null,
                    ]
                );
            }
        });

        return $session->fresh('records');
    }

    public function submit(AttendanceSession $session): AttendanceSession
    {
        if (! $session->isDraft()) {
            throw new DomainException('Only draft sessions can be submitted.');
        }

        if ($session->records()->count() === 0) {
            throw new DomainException('Cannot submit attendance without any marked students.');
        }

        $session->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        AuditLogger::log('attendance.session.submitted', $session);

        return $session->fresh();
    }

    public function approve(AttendanceSession $session, int $approvedBy): AttendanceSession
    {
        if (! $session->isSubmitted()) {
            throw new DomainException('Only submitted sessions can be approved.');
        }

        $session->update([
            'status' => 'approved',
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);

        AuditLogger::log('attendance.session.approved', $session);

        return $session->fresh();
    }

    public function returnToDraft(AttendanceSession $session): AttendanceSession
    {
        if (! $session->isSubmitted()) {
            throw new DomainException('Only submitted sessions can be returned to draft.');
        }

        $session->update(['status' => 'draft', 'submitted_at' => null]);

        AuditLogger::log('attendance.session.returned', $session);

        return $session->fresh();
    }

    /**
     * Attendance percentage for a student over a date range.
     * Counts present + late as "attended".
     */
    public function studentSummary(string $studentId, ?string $from = null, ?string $to = null): array
    {
        $query = AttendanceRecord::query()
            ->whereHas('session', function ($q) use ($from, $to) {
                $q->where('status', 'approved');
                if ($from) $q->whereDate('date', '>=', $from);
                if ($to)   $q->whereDate('date', '<=', $to);
            })
            ->where('student_id', $studentId);

        $total = (clone $query)->count();
        $present = (clone $query)->where('status', 'present')->count();
        $late = (clone $query)->where('status', 'late')->count();
        $absent = (clone $query)->where('status', 'absent')->count();
        $excused = (clone $query)->where('status', 'excused')->count();

        $attended = $present + $late;
        $percentage = $total > 0 ? round(($attended / $total) * 100, 2) : 0.0;

        return [
            'total' => $total,
            'present' => $present,
            'late' => $late,
            'absent' => $absent,
            'excused' => $excused,
            'attended' => $attended,
            'percentage' => $percentage,
        ];
    }
}