<?php

use App\Models\Employee;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    $this->school = School::factory()->create(['code' => 'SCH01']);
    $this->hr = User::factory()->create(['school_id' => $this->school->id]);
    $this->hr->assignRole('hr_manager');
});

it('creates an employee with a sequential number', function () {
    $this->actingAs($this->hr)->postJson('/api/v1/employees', [
        'first_name' => 'Sara',
        'last_name' => 'Mulu',
        'position' => 'Teacher',
        'hire_date' => '2025-09-01',
    ])->assertCreated()
        ->assertJsonPath('data.employee_number', 'SCH01-EMP-'.now()->format('Y').'-0001');
});

it('rejects a second active contract for the same employee', function () {
    $employee = Employee::factory()->create(['school_id' => $this->school->id]);

    $this->actingAs($this->hr)->postJson('/api/v1/employment-contracts', [
        'employee_id' => $employee->id,
        'contract_type' => 'permanent',
        'start_date' => '2025-09-01',
        'salary' => 15000,
    ])->assertCreated();

    $this->actingAs($this->hr)->postJson('/api/v1/employment-contracts', [
        'employee_id' => $employee->id,
        'contract_type' => 'fixed_term',
        'start_date' => '2026-01-01',
        'salary' => 18000,
    ])->assertStatus(422);
});

it('denies employee listing to users without permission', function () {
    $teacher = User::factory()->create(['school_id' => $this->school->id]);
    $teacher->assignRole('teacher');

    $this->actingAs($teacher)
        ->getJson('/api/v1/employees')
        ->assertForbidden();
});