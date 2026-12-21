<?php

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    Storage::fake('local');

    $this->school = School::factory()->create();
    $this->year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);
    $grade = GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $this->section = Section::factory()->create(['school_id' => $this->school->id, 'grade_level_id' => $grade->id, 'name' => 'A']);
    $this->subject = Subject::factory()->create(['school_id' => $this->school->id, 'code' => 'MATH']);

    $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
    $this->teacher->assignRole('teacher');

    $this->studentUser = User::factory()->create(['school_id' => $this->school->id]);
    $this->studentUser->assignRole('student');
    $this->student = Student::factory()->create(['school_id' => $this->school->id, 'user_id' => $this->studentUser->id]);
    $this->student->enrollments()->create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year->id,
        'section_id' => $this->section->id,
        'enrolled_at' => now()->toDateString(),
        'status' => 'active',
    ]);
});

it('lets a teacher create, publish and close an assignment', function () {
    $create = $this->actingAs($this->teacher)->postJson('/api/v1/assignments', [
        'section_id' => $this->section->id,
        'subject_id' => $this->subject->id,
        'academic_year_id' => $this->year->id,
        'title' => 'Chapter 1 Homework',
        'due_at' => now()->addWeek()->toIso8601String(),
        'max_score' => 50,
    ])->assertCreated();
    $id = $create->json('data.id');
    expect($create->json('data.status'))->toBe('draft');

    $this->actingAs($this->teacher)->postJson("/api/v1/assignments/{$id}/publish")
        ->assertOk()->assertJsonPath('data.status', 'published');

    $this->actingAs($this->teacher)->postJson("/api/v1/assignments/{$id}/close")
        ->assertOk()->assertJsonPath('data.status', 'closed');
});

it('runs the full submit → grade workflow', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id,
        'section_id' => $this->section->id,
        'subject_id' => $this->subject->id,
        'academic_year_id' => $this->year->id,
        'status' => 'published', 'published_at' => now(),
        'due_at' => now()->addWeek(), 'max_score' => 100,
    ]);

    $response = $this->actingAs($this->studentUser)
        ->post("/api/v1/assignments/{$assignment->id}/submit", [
            'content' => 'My answer',
            'files' => [UploadedFile::fake()->create('answer.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json']);

    $response->assertSuccessful();
    expect(Submission::count())->toBe(1);
    expect(Submission::first()->attachments()->count())->toBe(1);
    expect(Submission::first()->is_late)->toBeFalse();

    $submission = Submission::first();
    $this->actingAs($this->teacher)->postJson("/api/v1/submissions/{$submission->id}/grade", [
        'score' => 85, 'feedback' => 'Well done',
    ])->assertOk()->assertJsonPath('data.status', 'graded');
    expect($submission->fresh()->score)->toBe('85.00');
});

it('rejects late submission when not allowed', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->subDay(), 'allow_late_submission' => false,
    ]);

    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", [
        'content' => 'Too late',
    ])->assertStatus(422);
});

it('flags late submission when allowed', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->subDay(), 'allow_late_submission' => true,
    ]);

    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", [
        'content' => 'Late but allowed',
    ])->assertSuccessful();
    expect(Submission::first()->is_late)->toBeTrue();
});

it('rejects resubmission when not allowed', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->addWeek(), 'allow_resubmission' => false,
    ]);

    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", ['content' => 'First'])->assertSuccessful();
    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", ['content' => 'Second'])->assertStatus(422);
});

it('resets grade on resubmission when permitted', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->addWeek(), 'allow_resubmission' => true,
    ]);

    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", ['content' => 'First'])->assertSuccessful();
    $submission = Submission::first();
    $submission->update(['score' => 90, 'status' => 'graded', 'graded_at' => now(), 'graded_by' => $this->teacher->id]);

    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", ['content' => 'Second'])->assertSuccessful();
    $submission = $submission->fresh();
    expect($submission->score)->toBeNull();
    expect($submission->status)->toBe('submitted');
});

it('denies grading to non-teachers', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->addWeek(),
    ]);

    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", ['content' => 'Test'])->assertSuccessful();
    $submission = Submission::first();
    $this->actingAs($this->studentUser)->postJson("/api/v1/submissions/{$submission->id}/grade", ['score' => 90])->assertForbidden();
});

it('rejects score above max', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->addWeek(), 'max_score' => 100,
    ]);
    $this->actingAs($this->studentUser)->postJson("/api/v1/assignments/{$assignment->id}/submit", ['content' => 'Test'])->assertSuccessful();
    $submission = Submission::first();
    $this->actingAs($this->teacher)->postJson("/api/v1/submissions/{$submission->id}/grade", ['score' => 150])->assertStatus(422);
});

it('hides draft assignments from students', function () {
    $assignment = Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'draft',
    ]);
    $this->actingAs($this->studentUser)->getJson("/api/v1/assignments/{$assignment->id}")->assertForbidden();
});

it('lets a student list their assignments', function () {
    Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'published', 'due_at' => now()->addWeek(), 'title' => 'Visible assignment',
    ]);
    Assignment::factory()->create([
        'school_id' => $this->school->id, 'section_id' => $this->section->id,
        'subject_id' => $this->subject->id, 'academic_year_id' => $this->year->id,
        'status' => 'draft', 'title' => 'Hidden draft',
    ]);

    $response = $this->actingAs($this->studentUser)->getJson('/api/v1/assignments');
    $response->assertOk();
    expect($response->json('data'))->toHaveCount(1);
    expect($response->json('data.0.title'))->toBe('Visible assignment');
});
