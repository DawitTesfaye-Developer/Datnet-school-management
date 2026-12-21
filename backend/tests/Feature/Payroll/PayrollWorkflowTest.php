<?php

use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create(['code' => 'SCH01']);

    $this->hr = User::factory()->create(['school_id' => $this->school->id]);
    $this->hr->assignRole('hr_manager');

    // Salary structure: basic + 10% housing allowance + 5% tax deduction
    $this->structure = SalaryStructure::create([
        'school_id' => $this->school->id,
        'name' => 'Standard',
        'is_active' => true,
    ]);
    $this->structure->components()->createMany([
        ['name' => 'Housing', 'type' => 'allowance', 'amount_type' => 'percentage', 'amount' => 10],
        ['name' => 'Transport', 'type' => 'allowance', 'amount_type' => 'fixed', 'amount' => 500],
        ['name' => 'Income Tax', 'type' => 'deduction', 'amount_type' => 'percentage', 'amount' => 5, 'is_taxable' => false],
    ]);

    // Employee with active contract (basic 10,000)
    $this->employee = Employee::create([
        'school_id' => $this->school->id,
        'employee_number' => 'EMP-001',
        'first_name' => 'Hanna',
        'last_name' => 'Girma',
        'position' => 'Teacher',
        'hire_date' => now()->subYear()->toDateString(),
        'status' => 'active',
        'salary_structure_id' => $this->structure->id,
    ]);
    EmploymentContract::create([
        'employee_id' => $this->employee->id,
        'contract_type' => 'permanent',
        'start_date' => now()->subYear()->toDateString(),
        'salary' => 10000,
        'currency' => 'ETB',
        'status' => 'active',
    ]);

    // Second employee with no structure (basic only)
    $this->employee2 = Employee::create([
        'school_id' => $this->school->id,
        'employee_number' => 'EMP-002',
        'first_name' => 'Dawit',
        'last_name' => 'Mekonnen',
        'position' => 'Accountant',
        'hire_date' => now()->subYear()->toDateString(),
        'status' => 'active',
    ]);
    EmploymentContract::create([
        'employee_id' => $this->employee2->id,
        'contract_type' => 'permanent',
        'start_date' => now()->subYear()->toDateString(),
        'salary' => 8000,
        'currency' => 'ETB',
        'status' => 'active',
    ]);
});

it('creates a salary structure with components', function () {
    $response = $this->actingAs($this->hr)->postJson('/api/v1/salary-structures', [
        'name' => 'Manager Grade',
        'components' => [
            ['name' => 'Housing', 'type' => 'allowance', 'amount_type' => 'percentage', 'amount' => 15],
            ['name' => 'Tax', 'type' => 'deduction', 'amount_type' => 'percentage', 'amount' => 10],
        ],
    ])->assertCreated();

    expect($response->json('data.components'))->toHaveCount(2);
});

it('generates payslips for all active employees', function () {
    $period = $this->actingAs($this->hr)->postJson('/api/v1/payroll-periods', [
        'name' => 'November 2026',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ])->assertCreated()->json('data');

    $response = $this->actingAs($this->hr)
        ->postJson("/api/v1/payroll-periods/{$period['id']}/generate")
        ->assertOk();

    expect($response->json('data.generated_count'))->toBe(2);
    expect($response->json('data.period.status'))->toBe('active');

    $slips = Payslip::where('payroll_period_id', $period['id'])->get();
    expect($slips)->toHaveCount(2);

    // Employee 1: basic 10000, allowances = 10% + 500 = 1500, deduction = 5% = 500
    // gross = 11500, net = 11000
    $slip1 = $slips->firstWhere('employee_id', $this->employee->id);
    expect((float) $slip1->basic_salary)->toBe(10000.0);
    expect((float) $slip1->total_allowances)->toBe(1500.0);
    expect((float) $slip1->total_deductions)->toBe(500.0);
    expect((float) $slip1->gross_pay)->toBe(11500.0);
    expect((float) $slip1->net_pay)->toBe(11000.0);
    expect($slip1->items)->toHaveCount(3);

    // Employee 2: basic 8000, no structure → gross = net = 8000
    $slip2 = $slips->firstWhere('employee_id', $this->employee2->id);
    expect((float) $slip2->basic_salary)->toBe(8000.0);
    expect((float) $slip2->gross_pay)->toBe(8000.0);
    expect((float) $slip2->net_pay)->toBe(8000.0);
    expect($slip2->items)->toHaveCount(0);
});

it('is idempotent — running generate twice does not duplicate payslips', function () {
    $period = $this->actingAs($this->hr)->postJson('/api/v1/payroll-periods', [
        'name' => 'November 2026',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ])->json('data');

    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/generate")->assertOk();
    expect(Payslip::count())->toBe(2);

    // Second generate on already-active period is rejected (not in draft)
    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/generate")->assertStatus(422);
});

it('marks a payslip as paid and blocks closing until all paid', function () {
    $period = $this->actingAs($this->hr)->postJson('/api/v1/payroll-periods', [
        'name' => 'November 2026',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ])->json('data');

    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/generate")->assertOk();

    // Cannot close yet
    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/close")->assertStatus(422);

    $slips = Payslip::where('payroll_period_id', $period['id'])->get();
    foreach ($slips as $slip) {
        $this->actingAs($this->hr)->postJson("/api/v1/payslips/{$slip->id}/pay", [
            'payment_method' => 'bank_transfer',
        ])->assertOk()->assertJsonPath('data.status', 'paid');
    }

    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/close")
        ->assertOk()->assertJsonPath('data.status', 'closed');
});

it('reports accurate period summary', function () {
    $period = $this->actingAs($this->hr)->postJson('/api/v1/payroll-periods', [
        'name' => 'November 2026',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ])->json('data');

    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/generate")->assertOk();

    $summary = $this->actingAs($this->hr)
        ->getJson("/api/v1/payroll-periods/{$period['id']}/summary")
        ->assertOk()->json('data');

    expect($summary['payslip_count'])->toBe(2);
    expect($summary['paid_count'])->toBe(0);
    // Employee 1 net 11000 + Employee 2 net 8000 = 19000
    expect((float) $summary['total_net'])->toBe(19000.0);
});

it('denies payroll access to teachers', function () {
    $teacher = User::factory()->create(['school_id' => $this->school->id]);
    $teacher->assignRole('teacher');

    $this->actingAs($teacher)->getJson('/api/v1/payroll-periods')->assertForbidden();
    $this->actingAs($teacher)->getJson('/api/v1/payslips')->assertForbidden();
});

it('lists payslips for an employee', function () {
    $period = $this->actingAs($this->hr)->postJson('/api/v1/payroll-periods', [
        'name' => 'November 2026',
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
    ])->json('data');

    $this->actingAs($this->hr)->postJson("/api/v1/payroll-periods/{$period['id']}/generate")->assertOk();

    $response = $this->actingAs($this->hr)
        ->getJson("/api/v1/employees/{$this->employee->id}/payslips")
        ->assertOk();

    expect($response->json('data'))->toHaveCount(1);
});
