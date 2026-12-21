<?php

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create();
    $this->otherSchool = School::factory()->create();

    $this->manager = User::factory()->create(['school_id' => $this->school->id]);
    $this->manager->assignRole('academic_manager');

    $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
    $this->teacher->assignRole('teacher');

    $this->outsider = User::factory()->create(['school_id' => $this->otherSchool->id]);
    $this->outsider->assignRole('academic_manager');
});

it('lists academic years for the current school only', function () {
    AcademicYear::factory()->create(['school_id' => $this->school->id, 'name' => 'A-2025']);
    AcademicYear::factory()->create(['school_id' => $this->otherSchool->id, 'name' => 'B-2025']);

    $response = $this->actingAs($this->manager)->getJson('/api/v1/academic-years');

    $response->assertOk()->assertJsonCount(1, 'data');
    expect($response->json('data.0.name'))->toBe('A-2025');
});

it('creates an academic year with permission', function () {
    $response = $this->actingAs($this->manager)->postJson('/api/v1/academic-years', [
        'name' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
        'is_current' => false,
    ]);

    $response->assertCreated()->assertJsonPath('data.name', '2026/2027');
    expect(AcademicYear::where('name', '2026/2027')->count())->toBe(1);
});

it('denies creation without manage permission', function () {
    $this->actingAs($this->teacher)->postJson('/api/v1/academic-years', [
        'name' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
    ])->assertForbidden();
});

it('denies cross-school access to a specific year', function () {
    $year = AcademicYear::factory()->create(['school_id' => $this->otherSchool->id]);

    $this->actingAs($this->manager)
        ->getJson('/api/v1/academic-years/'.$year->id)
        ->assertNotFound(); // global scope filters it out first
});

it('validates dates', function () {
    $this->actingAs($this->manager)->postJson('/api/v1/academic-years', [
        'name' => 'Bad',
        'start_date' => '2026-09-01',
        'end_date' => '2025-01-01', // before start
    ])->assertStatus(422)->assertJsonValidationErrors('end_date');
});

it('sets exactly one current year', function () {
    $a = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);
    $b = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => false]);

    $this->actingAs($this->manager)
        ->postJson('/api/v1/academic-years/'.$b->id.'/set-current')
        ->assertOk();

    expect($a->fresh()->is_current)->toBeFalse();
    expect($b->fresh()->is_current)->toBeTrue();
});