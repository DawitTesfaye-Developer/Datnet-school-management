<?php

namespace Database\Factories;

use App\Models\SalaryStructure;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SalaryStructureFactory extends Factory
{
    protected $model = SalaryStructure::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Structure '.Str::upper(Str::random(5)),
            'is_active' => true,
        ];
    }
}
