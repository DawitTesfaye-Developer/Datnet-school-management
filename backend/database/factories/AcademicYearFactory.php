<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        $start = now()->startOfYear();

        return [
            'school_id' => School::factory(),
            'name' => sprintf(
                '%d/%d-%s',
                $start->year,
                $start->year + 1,
                fake()->unique()->numerify('####')
            ),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addMonths(10)->toDateString(),
            'is_current' => true,
        ];
    }
}