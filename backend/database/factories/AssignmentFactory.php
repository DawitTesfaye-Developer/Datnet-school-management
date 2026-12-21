<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\School;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'section_id' => Section::factory(),
            'subject_id' => Subject::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'title' => 'Assignment '.Str::upper(Str::random(6)),
            'description' => fake()->sentence(8),
            'due_at' => now()->addWeek(),
            'max_score' => 100,
            'allow_late_submission' => false,
            'allow_resubmission' => false,
            'status' => 'draft',
        ];
    }
}
