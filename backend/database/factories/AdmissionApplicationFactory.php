<?php

namespace Database\Factories;

use App\Models\AdmissionApplication;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AdmissionApplicationFactory extends Factory
{
    protected $model = AdmissionApplication::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'application_number' => 'TMP-'.Str::upper(Str::random(8)),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'middle_name' => null,
            'date_of_birth' => fake()->date('Y-m-d', '-6 years'),
            'gender' => fake()->randomElement(['male', 'female']),
            'guardian_name' => fake()->name(),
            'guardian_phone' => '+251'.fake()->numerify('9#########'),
            'guardian_email' => null,
            'status' => 'submitted',
        ];
    }
}