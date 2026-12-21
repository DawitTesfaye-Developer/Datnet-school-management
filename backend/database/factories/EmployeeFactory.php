<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'employee_number' => 'EMP-'.Str::upper(Str::random(6)),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'position' => fake()->randomElement(['Teacher', 'Accountant', 'Librarian', 'Cleaner']),
            'hire_date' => fake()->date('Y-m-d', '-3 years'),
            'status' => 'active',
        ];
    }
}