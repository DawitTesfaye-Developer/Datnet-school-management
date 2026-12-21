<?php

namespace App\Services;

use App\Models\AdmissionApplication;
use App\Models\AcademicYear;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class AdmissionService
{
    public function __construct(
        private StudentIdGenerator $studentIds,
        private EnrollmentService $enrollments,
    ) {}

    /**
     * Approve an admission application and turn it into a real student.
     * Optionally enrolls the student into a section in the same transaction.
     *
     * @param  array{section_id?: ?string, academic_year_id?: ?string}  $options
     */
    public function approve(AdmissionApplication $application, array $options = []): Student
    {
        if (! in_array($application->status, ['submitted', 'under_review'], true)) {
            throw new DomainException('Only submitted or under-review applications can be approved.');
        }

        return DB::transaction(function () use ($application, $options) {
            $school = School::findOrFail($application->school_id);

            // 1. Create the student.
            $student = Student::create([
                'school_id' => $school->id,
                'student_number' => $this->studentIds->next($school),
                'first_name' => $application->first_name,
                'last_name' => $application->last_name,
                'middle_name' => $application->middle_name,
                'date_of_birth' => $application->date_of_birth,
                'gender' => $application->gender,
                'status' => 'active',
            ]);

            // 2. Guardian: create or reuse, then link.
            $guardian = $this->resolveGuardian($application);
            $student->guardians()->attach($guardian->id, [
                'is_primary' => true,
                'relation' => 'parent',
            ]);

            // 3. Optional enrollment.
            if (! empty($options['section_id']) && ! empty($options['academic_year_id'])) {
                $section = Section::findOrFail($options['section_id']);
                $year = AcademicYear::findOrFail($options['academic_year_id']);
                $this->enrollments->enroll($student, $section, $year);
            }

            // 4. Close out the application.
            $application->update([
                'status' => 'enrolled',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            AuditLogger::log('admission.approved', $application, [
                'student_id' => $student->id,
                'student_number' => $student->student_number,
                'enrolled' => ! empty($options['section_id']),
            ]);

            return $student;
        });
    }

    public function reject(AdmissionApplication $application, ?string $reason = null): AdmissionApplication
    {
        if (! in_array($application->status, ['submitted', 'under_review'], true)) {
            throw new DomainException('Only submitted or under-review applications can be rejected.');
        }

        $application->update([
            'status' => 'rejected',
            'notes' => $reason,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        AuditLogger::log('admission.rejected', $application, ['reason' => $reason]);

        return $application->fresh();
    }

    public function markUnderReview(AdmissionApplication $application): AdmissionApplication
    {
        if ($application->status !== 'submitted') {
            throw new DomainException('Only submitted applications can be marked under review.');
        }

        $application->update(['status' => 'under_review']);

        return $application->fresh();
    }

    private function resolveGuardian(AdmissionApplication $application): Guardian
    {
        if ($application->guardian_email) {
            $existing = Guardian::where('school_id', $application->school_id)
                ->where('email', $application->guardian_email)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        [$firstName, $lastName] = array_pad(
            preg_split('/\s+/', trim($application->guardian_name), 2),
            2,
            ''
        );

        return Guardian::create([
            'school_id' => $application->school_id,
            'first_name' => $firstName,
            'last_name' => $lastName ?: $firstName,
            'email' => $application->guardian_email,
            'phone' => $application->guardian_phone,
        ]);
    }
}