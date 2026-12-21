<?php

namespace Database\Factories;

use App\Models\AttendanceSession;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceSessionFactory extends Factory
{
    protected $model = AttendanceSession::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'section_id' => Section::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'taken_by' => User::factory(),
            'date' => now()->toDateString(),
            'session_type' => 'daily',
            'status' => 'draft',
        ];
    }
}