<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeLevelFactory extends Factory
{
    protected $model = GradeLevel::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Grade '.fake()->unique()->numberBetween(1, 12),
            'level' => fake()->unique()->numberBetween(1, 12),
            'stage' => 'secondary',
        ];
    }
}