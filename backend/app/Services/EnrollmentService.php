<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function enroll(Student $student, Section $section, AcademicYear $year): Enrollment
    {
        return DB::transaction(function () use ($student, $section, $year) {
            // Friendly pre-check; the unique constraint is the final guard.
            if (Enrollment::where('student_id', $student->id)
                ->where('academic_year_id', $year->id)
                ->exists()) {
                throw new DomainException('Student already has an enrollment for this academic year.');
            }

            $enrollment = Enrollment::create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'section_id' => $section->id,
                'enrolled_at' => now()->toDateString(),
                'status' => 'active',
            ]);

            $this->record($enrollment, 'created');

            AuditLogger::log('enrollment.created', $enrollment);

            return $enrollment;
        });
    }

    public function withdraw(Enrollment $enrollment, ?string $notes = null): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $notes) {
            abort_unless($enrollment->status === 'active', 422, 'Only active enrollments can be withdrawn.');

            $enrollment->update([
                'status' => 'withdrawn',
                'ended_at' => now()->toDateString(),
                'notes' => $notes,
            ]);

            $this->record($enrollment, 'withdrawn');

            AuditLogger::log('enrollment.withdrawn', $enrollment);

            return $enrollment;
        });
    }

    public function transfer(Enrollment $enrollment, Section $to, ?string $notes = null): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $to, $notes) {
            abort_unless($enrollment->status === 'active', 422, 'Only active enrollments can be transferred.');

            $enrollment->update([
                'section_id' => $to->id,
                'notes' => $notes,
            ]);

            $this->record($enrollment, 'transferred', [
                'section_from' => $enrollment->getOriginal('section_id'),
                'section_to' => $to->id,
            ]);

            AuditLogger::log('enrollment.transferred', $enrollment);

            return $enrollment->fresh();
        });
    }

    protected function record(Enrollment $enrollment, string $event, array $meta = []): void
    {
        $enrollment->histories()->create([
            'event' => $event,
            'meta' => $meta ?: null,
            'actor_id' => auth()->id(),
        ]);
    }
}