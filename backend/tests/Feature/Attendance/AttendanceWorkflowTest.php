<?php

use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create();
    $this->year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);
    $grade = GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $this->section = Section::factory()->create([
        'school_id' => $this->school->id, 'grade_level_id' => $grade->id, 'name' => 'A',
    ]);

    $this->student = Student::factory()->create(['school_id' => $this->school->id]);
    $this->student->enrollments()->create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year->id,
        'section_id' => $this->section->id,
        'enrolled_at' => now()->toDateString(),
        'status' => 'active',
    ]);

    $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
    $this->teacher->assignRole('teacher');

    $this->director = User::factory()->create(['school_id' => $this->school->id]);
    $this->director->assignRole('school_director');
});

it('runs the full draft → submitted → approved workflow', function () {
    // 1. Create session
    $create = $this->actingAs($this->teacher)->postJson('/api/v1/attendance/sessions', [
        'section_id' => $this->section->id,
        'academic_year_id' => $this->year->id,
        'date' => now()->toDateString(),
        'session_type' => 'daily',
    ])->assertCreated();

    $id = $create->json('data.id');
    expect($create->json('data.status'))->toBe('draft');

    // 2. Save a record
    $this->actingAs($this->teacher)->postJson("/api/v1/attendance/sessions/$id/records", [
        'records' => [
            ['student_id' => $this->student->id, 'status' => 'present'],
        ],
    ])->assertOk();

    // 3. Submit
    $this->actingAs($this->teacher)
        ->postJson("/api/v1/attendance/sessions/$id/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted');

    // 4. Approve (requires approve permission)
    $this->actingAs($this->director)
        ->postJson("/api/v1/attendance/sessions/$id/approve")
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    // 5. Cannot edit approved session
    $this->actingAs($this->teacher)
        ->postJson("/api/v1/attendance/sessions/$id/records", [
            'records' => [['student_id' => $this->student->id, 'status' => 'absent']],
        ])->assertStatus(422);
});

it('rejects duplicate sessions for the same day/section', function () {
    $this->actingAs($this->teacher)->postJson('/api/v1/attendance/sessions', [
        'section_id' => $this->section->id,
        'academic_year_id' => $this->year->id,
        'date' => '2025-11-01',
        'session_type' => 'daily',
    ])->assertCreated();

    // Same payload → returns the same session (idempotent), not a 500.
    $second = $this->actingAs($this->teacher)->postJson('/api/v1/attendance/sessions', [
        'section_id' => $this->section->id,
        'academic_year_id' => $this->year->id,
        'date' => '2025-11-01',
        'session_type' => 'daily',
    ])->assertCreated();

    expect(AttendanceSession::whereDate('date', '2025-11-01')->count())->toBe(1);
});

it('computes attendance percentage', function () {
    $session = AttendanceSession::factory()->create([
        'school_id' => $this->school->id,
        'section_id' => $this->section->id,
        'academic_year_id' => $this->year->id,
        'teacher_id' => null,
        'taken_by' => $this->teacher->id,
        'date' => '2025-11-01',
        'session_type' => 'daily',
        'status' => 'approved',
        'approved_by' => $this->director->id,
        'approved_at' => now(),
    ]);

    \App\Models\AttendanceRecord::create([
        'attendance_session_id' => $session->id,
        'student_id' => $this->student->id,
        'status' => 'present',
    ]);

    $this->actingAs($this->director)
        ->getJson("/api/v1/attendance/students/{$this->student->id}/summary")
        ->assertOk()
        ->assertJsonPath('data.percentage', 100);
});

it('cannot submit an empty session', function () {
    $create = $this->actingAs($this->teacher)->postJson('/api/v1/attendance/sessions', [
        'section_id' => $this->section->id,
        'academic_year_id' => $this->year->id,
        'date' => '2025-11-02',
        'session_type' => 'daily',
    ])->assertCreated();

    $this->actingAs($this->teacher)
        ->postJson('/api/v1/attendance/sessions/'.$create->json('data.id').'/submit')
        ->assertStatus(422);
});