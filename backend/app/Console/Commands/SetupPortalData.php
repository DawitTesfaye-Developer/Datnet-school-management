<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\User;
use App\Models\Student;
use App\Models\Guardian;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\Subject;
use App\Models\Assignment;
use App\Models\Invoice;
use App\Models\AttendanceSession;
use App\Models\AttendanceRecord;
use Spatie\Permission\Models\Role;

class SetupPortalData extends Command
{
    protected $signature = 'datnet:portal-setup';
    protected $description = 'Create demo data for parent + student portals';

    public function handle(): int
    {
        $this->info('=== Before ===');
        $this->line('  Schools:       '.School::count());
        $this->line('  AcademicYears: '.AcademicYear::count());
        $this->line('  GradeLevels:   '.GradeLevel::count());
        $this->line('  Users:         '.User::count());
        $this->line('  Students:      '.Student::count());

        // School
        $school = School::where('slug', 'demo-school')->first();
        if (!$school) {
            $school = School::create([
                'name' => 'Demo School',
                'slug' => 'demo-school',
                'code' => 'DEMO01',
                'country' => 'ET',
                'currency' => 'ETB',
                'timezone' => 'Africa/Addis_Ababa',
                'is_active' => true,
            ]);
            $this->line('→ Created school');
        }

        // Academic year
        $year = AcademicYear::where('school_id', $school->id)->where('is_current', true)->first();
        if (!$year) {
            $year = AcademicYear::create([
                'school_id' => $school->id,
                'name' => '2026/2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-06-30',
                'is_current' => true,
            ]);
            $this->line("→ Created academic year {$year->name}");
        }

        // Grade 12 + Section A
        $grade12 = GradeLevel::where('school_id', $school->id)->where('level', 12)->first();
        if (!$grade12) {
            $grade12 = GradeLevel::create([
                'school_id' => $school->id,
                'name' => 'Grade 12',
                'level' => 12,
                'stage' => 'secondary',
            ]);
            $this->line('→ Created Grade 12');
        }
        $section = Section::firstOrCreate(
            ['school_id' => $school->id, 'grade_level_id' => $grade12->id, 'name' => 'A'],
            ['capacity' => 40]
        );

        // Roles
        foreach (['student', 'parent', 'teacher', 'school_director'] as $r) {
            Role::firstOrCreate(['name' => $r, 'guard_name' => 'web']);
        }

        // Student user
        $studentUser = User::firstOrCreate(
            ['email' => 'student@demo.school'],
            [
                'school_id' => $school->id,
                'name' => 'Meron Tesfaye',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );
        if (!$studentUser->hasRole('student')) $studentUser->assignRole('student');

        // Student record
        $student = Student::firstOrCreate(
            ['student_number' => 'G12-001'],
            [
                'school_id' => $school->id,
                'user_id' => $studentUser->id,
                'first_name' => 'Meron',
                'last_name' => 'Tesfaye',
                'status' => 'active',
            ]
        );
        if (!$student->user_id) $student->update(['user_id' => $studentUser->id]);

        // Enrollment
        Enrollment::firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            [
                'school_id' => $school->id,
                'section_id' => $section->id,
                'enrolled_at' => now(),
                'status' => 'active',
            ]
        );

        // Parent user
        $parentUser = User::firstOrCreate(
            ['email' => 'parent@demo.school'],
            [
                'school_id' => $school->id,
                'name' => 'Tigist Alemu',
                'password' => bcrypt('password'),
                'is_active' => true,
            ]
        );
        if (!$parentUser->hasRole('parent')) $parentUser->assignRole('parent');

        // Guardian
        $guardian = Guardian::firstOrCreate(
            ['school_id' => $school->id, 'email' => 'parent@demo.school'],
            [
                'user_id' => $parentUser->id,
                'first_name' => 'Tigist',
                'last_name' => 'Alemu',
                'phone' => '+251911000111',
            ]
        );
        if (!$guardian->user_id) $guardian->update(['user_id' => $parentUser->id]);

        if (!$guardian->students()->where('student_id', $student->id)->exists()) {
            $guardian->students()->attach($student->id, ['is_primary' => true, 'relation' => 'mother']);
        }

        // Director (for taken_by)
        $director = User::where('email', 'director@demo.school')->first();
        if (!$director) {
            $director = User::firstOrCreate(
                ['email' => 'director@demo.school'],
                [
                    'school_id' => $school->id,
                    'name' => 'School Director',
                    'password' => bcrypt('password'),
                    'is_active' => true,
                ]
            );
            if (!$director->hasRole('school_director')) $director->assignRole('school_director');
        }

        // Subject
        $subject = Subject::firstOrCreate(
            ['school_id' => $school->id, 'code' => 'MATH12'],
            ['name' => 'Mathematics']
        );

        // Assignment
        Assignment::firstOrCreate(
            ['title' => 'Chapter 1 practice', 'section_id' => $section->id],
            [
                'school_id' => $school->id,
                'subject_id' => $subject->id,
                'academic_year_id' => $year->id,
                'description' => 'Complete problems 1-10',
                'due_at' => now()->addDays(7),
                'max_score' => 20,
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        // Invoice
        Invoice::firstOrCreate(
            ['invoice_number' => 'DEMO-INV-001'],
            [
                'school_id' => $school->id,
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'issued_date' => now(),
                'due_date' => now()->addDays(30),
                'subtotal' => 1000,
                'total' => 1000,
                'paid_amount' => 0,
                'balance' => 1000,
                'currency' => 'ETB',
                'status' => 'sent',
            ]
        );

        // Attendance — 2 approved present days
        foreach ([1, 2] as $daysAgo) {
            $date = now()->subDays($daysAgo)->toDateString();
            $session = AttendanceSession::firstOrCreate(
                ['section_id' => $section->id, 'date' => $date, 'session_type' => 'daily'],
                [
                    'school_id' => $school->id,
                    'academic_year_id' => $year->id,
                    'taken_by' => $director->id,
                    'status' => 'approved',
                    'submitted_at' => now(),
                    'approved_at' => now(),
                ]
            );
            AttendanceRecord::firstOrCreate(
                ['attendance_session_id' => $session->id, 'student_id' => $student->id],
                ['status' => 'present']
            );
        }

        $this->newLine();
        $this->info('=== After ===');
        $this->line("  Academic year: {$year->name}");
        $this->line("  Grade:         {$grade12->name} / Section {$section->name}");
        $this->line("  Student:       {$student->first_name} {$student->last_name} ({$student->student_number})");
        $this->line("  Parent:        {$guardian->first_name} {$guardian->last_name}");
        $this->newLine();
        $this->info('✅ Setup complete — log in as:');
        $this->line('  student@demo.school / password');
        $this->line('  parent@demo.school / password');

        return self::SUCCESS;
    }
}
