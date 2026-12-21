<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use App\Models\School;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'grade_level_id' => GradeLevel::factory(),
            'name' => fake()->randomLetter(),
            'capacity' => 40,
        ];
    }
}