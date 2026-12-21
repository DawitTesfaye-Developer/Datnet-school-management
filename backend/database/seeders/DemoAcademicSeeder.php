<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\GradeLevel;
use App\Models\Section;
use App\Models\School;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Database\Seeder;

class DemoAcademicSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('slug', 'demo-school')->first();
        if (! $school) return;

        $year = AcademicYear::firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025/2026'],
            [
                'start_date' => '2025-09-01',
                'end_date' => '2026-06-30',
                'is_current' => true,
            ]
        );

        foreach ([
            ['name' => 'Term 1', 'order' => 1, 'start_date' => '2025-09-01', 'end_date' => '2025-11-30'],
            ['name' => 'Term 2', 'order' => 2, 'start_date' => '2025-12-01', 'end_date' => '2026-03-15'],
            ['name' => 'Term 3', 'order' => 3, 'start_date' => '2026-03-16', 'end_date' => '2026-06-30'],
        ] as $term) {
            Term::firstOrCreate(
                ['academic_year_id' => $year->id, 'name' => $term['name']],
                $term + ['school_id' => $school->id]
            );
        }

        // Grade 9–12
        $grades = [];
        foreach ([9, 10, 11, 12] as $level) {
            $grades[$level] = GradeLevel::firstOrCreate(
                ['school_id' => $school->id, 'level' => $level],
                ['name' => "Grade {$level}", 'stage' => 'secondary']
            );
        }

        // Sections A/B per grade
        foreach ($grades as $grade) {
            foreach (['A', 'B'] as $letter) {
                Section::firstOrCreate(
                    ['grade_level_id' => $grade->id, 'name' => $letter],
                    ['school_id' => $school->id, 'capacity' => 40]
                );
            }
        }

        foreach ([
            ['name' => 'Mathematics', 'code' => 'MATH'],
            ['name' => 'English', 'code' => 'ENG'],
            ['name' => 'Physics', 'code' => 'PHY'],
            ['name' => 'Chemistry', 'code' => 'CHEM'],
            ['name' => 'Biology', 'code' => 'BIO'],
            ['name' => 'Amharic', 'code' => 'AMH'],
            ['name' => 'History', 'code' => 'HIST'],
        ] as $subject) {
            Subject::firstOrCreate(
                ['school_id' => $school->id, 'code' => $subject['code']],
                $subject
            );
        }

        foreach (['Block A', 'Block B'] as $name) {
            Classroom::firstOrCreate(
                ['school_id' => $school->id, 'name' => $name],
                ['capacity' => 45]
            );
        }

        $this->command?->info('Academic structure seeded for '.$school->name);
    }
}