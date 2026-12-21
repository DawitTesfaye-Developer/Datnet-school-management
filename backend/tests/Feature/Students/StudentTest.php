<?php

use App\Models\School;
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

it('generates sequential student numbers', function () {
    $this->actingAs($this->registrar)
        ->postJson('/api/v1/students', [
            'first_name' => 'Abebe', 'last_name' => 'Kebede',
        ])->assertCreated()
        ->assertJsonPath('data.student_number', 'SCH01-'.now()->format('Y').'-0001');

    $this->actingAs($this->registrar)
        ->postJson('/api/v1/students', [
            'first_name' => 'Sara', 'last_name' => 'Mulu',
        ])->assertCreated()
        ->assertJsonPath('data.student_number', 'SCH01-'.now()->format('Y').'-0002');
});

it('rejects duplicate enrollment via DB constraint', function () {
    $year = \App\Models\AcademicYear::factory()->create(['school_id' => $this->school->id]);
    $grade = \App\Models\GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $section = \App\Models\Section::factory()->create([
        'school_id' => $this->school->id, 'grade_level_id' => $grade->id, 'name' => 'A',
    ]);

    $student = Student::factory()->create(['school_id' => $this->school->id]);

    $this->actingAs($this->registrar)
        ->postJson("/api/v1/students/{$student->id}/enroll", [
            'section_id' => $section->id,
            'academic_year_id' => $year->id,
        ])->assertCreated();

    $this->actingAs($this->registrar)
        ->postJson("/api/v1/students/{$student->id}/enroll", [
            'section_id' => $section->id,
            'academic_year_id' => $year->id,
        ])->assertStatus(422);
});