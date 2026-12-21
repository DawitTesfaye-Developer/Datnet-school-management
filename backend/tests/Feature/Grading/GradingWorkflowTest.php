<?php

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create();
    $this->year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);
    $this->term = Term::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id]);
    $this->grade = GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $this->section = Section::factory()->create([
        'school_id' => $this->school->id, 'grade_level_id' => $this->grade->id, 'name' => 'A',
    ]);
    $this->subject = Subject::factory()->create(['school_id' => $this->school->id, 'code' => 'MATH']);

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

    $this->examiner = User::factory()->create(['school_id' => $this->school->id]);
    $this->examiner->assignRole('examination_officer');
});

it('runs the full exam grading workflow', function () {
    // 1. Create exam
    $exam = $this->actingAs($this->examiner)->postJson('/api/v1/exams', [
        'academic_year_id' => $this->year->id,
        'term_id' => $this->term->id,
        'name' => 'Midterm 1',
        'type' => 'midterm',
        'weight' => 40,
    ])->assertCreated()->json('data');
    $examId = $exam['id'];

    // 2. Add a subject
    $examSubject = $this->actingAs($this->examiner)->postJson("/api/v1/exams/{$examId}/subjects", [
        'subject_id' => $this->subject->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100,
        'pass_mark' => 50,
    ])->assertCreated()->json('data');
    $subjectId = $examSubject['id'];

    // 3. Activate exam
    $this->actingAs($this->examiner)->postJson("/api/v1/exams/{$examId}/activate")
        ->assertOk()->assertJsonPath('data.status', 'active');

    // 4. Teacher enters a score
    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subjectId}/grades", [
        'grades' => [
            ['student_id' => $this->student->id, 'score' => 85],
        ],
    ])->assertOk();

    // 5. Submit
    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subjectId}/submit")->assertOk();

    // 6. Review
    $this->actingAs($this->examiner)->postJson("/api/v1/exam-subjects/{$subjectId}/review")->assertOk();

    // 7. Publish exam
    $this->actingAs($this->examiner)->postJson("/api/v1/exams/{$examId}/publish")
        ->assertOk()->assertJsonPath('data.status', 'published');

    // 8. Grade is marked published
    expect(Grade::first()->published_at)->not->toBeNull();
});

it('rejects scores above max', function () {
    $exam = Exam::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'status' => 'active']);
    $subject = $exam->subjects()->create([
        'subject_id' => $this->subject->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100,
        'pass_mark' => 50,
    ]);

    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subject->id}/grades", [
        'grades' => [['student_id' => $this->student->id, 'score' => 150]],
    ])->assertStatus(422);
});

it('cannot submit a second time', function () {
    $exam = Exam::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'status' => 'active']);
    $subject = $exam->subjects()->create([
        'subject_id' => $this->subject->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100, 'pass_mark' => 50,
    ]);

    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subject->id}/grades", [
        'grades' => [['student_id' => $this->student->id, 'score' => 80]],
    ])->assertOk();

    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subject->id}/submit")->assertOk();
    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subject->id}/submit")->assertStatus(422);
});

it('cannot publish with unreviewed grades', function () {
    $exam = Exam::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'status' => 'active']);
    $subject = $exam->subjects()->create([
        'subject_id' => $this->subject->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100, 'pass_mark' => 50,
    ]);

    $this->actingAs($this->teacher)->postJson("/api/v1/exam-subjects/{$subject->id}/grades", [
        'grades' => [['student_id' => $this->student->id, 'score' => 80]],
    ])->assertOk();

    $this->actingAs($this->examiner)->postJson("/api/v1/exams/{$exam->id}/publish")->assertStatus(422);
});

it('corrects a published grade with audit', function () {
    $exam = Exam::factory()->create(['school_id' => $this->school->id, 'academic_year_id' => $this->year->id, 'status' => 'active']);
    $subject = $exam->subjects()->create([
        'subject_id' => $this->subject->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100, 'pass_mark' => 50,
    ]);
    $grade = $subject->grades()->create([
        'student_id' => $this->student->id,
        'score' => 80,
        'published_at' => now(),
    ]);

    $this->actingAs($this->examiner)->postJson("/api/v1/grades/{$grade->id}/correct", [
        'score' => 88,
        'reason' => 'Data entry error corrected',
    ])->assertOk()->assertJsonPath('data.score', '88.00');

    expect($grade->fresh()->score)->toBe('88.00');
    expect(\App\Models\AuditLog::where('event', 'grade.corrected')->exists())->toBeTrue();
});