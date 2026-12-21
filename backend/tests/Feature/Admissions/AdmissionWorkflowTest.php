<?php

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create(['code' => 'SCH01']);
    $this->registrar = User::factory()->create(['school_id' => $this->school->id]);
    $this->registrar->assignRole('registrar');
});

it('creates an application with a sequential number', function () {
    $response = $this->actingAs($this->registrar)->postJson('/api/v1/admission-applications', [
        'first_name' => 'Abebe',
        'last_name' => 'Kebede',
        'guardian_name' => 'Tigist Alemu',
        'guardian_phone' => '+251911000111',
    ]);

    $response->assertCreated();
    expect($response->json('data.application_number'))
        ->toBe('SCH01-ADM-'.now()->format('Y').'-0001');
    expect($response->json('data.status'))->toBe('submitted');
});

it('approves an application and creates a student + guardian', function () {
    $application = AdmissionApplication::factory()->create([
        'school_id' => $this->school->id,
        'status' => 'submitted',
    ]);

    $response = $this->actingAs($this->registrar)
        ->postJson("/api/v1/admission-applications/{$application->id}/approve");

    $response->assertOk()
        ->assertJsonPath('data.first_name', $application->first_name)
        ->assertJsonCount(1, 'data.guardians');

    expect(Student::where('first_name', $application->first_name)->count())->toBe(1);
    expect(Guardian::where('phone', $application->guardian_phone)->count())->toBe(1);
    expect($application->fresh()->status)->toBe('enrolled');
});

it('approves and enrolls in a section when supplied', function () {
    $grade = GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $section = Section::factory()->create([
        'school_id' => $this->school->id, 'grade_level_id' => $grade->id, 'name' => 'A',
    ]);
    $year = AcademicYear::factory()->create(['school_id' => $this->school->id]);

    $application = AdmissionApplication::factory()->create([
        'school_id' => $this->school->id,
        'status' => 'submitted',
    ]);

    $response = $this->actingAs($this->registrar)
        ->postJson("/api/v1/admission-applications/{$application->id}/approve", [
            'section_id' => $section->id,
            'academic_year_id' => $year->id,
        ]);

    $response->assertOk()->assertJsonCount(1, 'data.enrollments');
});

it('rejects an application', function () {
    $application = AdmissionApplication::factory()->create([
        'school_id' => $this->school->id,
        'status' => 'submitted',
    ]);

    $this->actingAs($this->registrar)
        ->postJson("/api/v1/admission-applications/{$application->id}/reject", [
            'reason' => 'Incomplete documents',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    expect($application->fresh()->notes)->toBe('Incomplete documents');
});

it('cannot approve an already-approved application', function () {
    $application = AdmissionApplication::factory()->create([
        'school_id' => $this->school->id,
        'status' => 'enrolled',
    ]);

    $this->actingAs($this->registrar)
        ->postJson("/api/v1/admission-applications/{$application->id}/approve")
        ->assertStatus(422);
});

it('requires approval permissions', function () {
    $teacher = User::factory()->create(['school_id' => $this->school->id]);
    $teacher->assignRole('teacher');

    $application = AdmissionApplication::factory()->create([
        'school_id' => $this->school->id,
        'status' => 'submitted',
    ]);

    $this->actingAs($teacher)
        ->postJson("/api/v1/admission-applications/{$application->id}/approve")
        ->assertForbidden();
});