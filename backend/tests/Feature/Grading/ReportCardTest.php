<?php

use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\GradingScale;
use App\Models\GradeLevel;
use App\Models\ReportCard;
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
    $this->math = Subject::factory()->create(['school_id' => $this->school->id, 'code' => 'MATH']);
    $this->eng = Subject::factory()->create(['school_id' => $this->school->id, 'code' => 'ENG']);

    GradingScale::create(['school_id' => $this->school->id, 'name' => 'Standard', 'is_active' => true])
        ->items()->createMany([
            ['grade' => 'A', 'min_score' => 90, 'gpa_points' => 4.0],
            ['grade' => 'B', 'min_score' => 80, 'gpa_points' => 3.0],
            ['grade' => 'C', 'min_score' => 70, 'gpa_points' => 2.0],
            ['grade' => 'D', 'min_score' => 60, 'gpa_points' => 1.0],
            ['grade' => 'F', 'min_score' => 0, 'gpa_points' => 0.0],
        ]);

    $this->student = Student::factory()->create(['school_id' => $this->school->id]);
    $this->student->enrollments()->create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year->id,
        'section_id' => $this->section->id,
        'enrolled_at' => now()->toDateString(),
        'status' => 'active',
    ]);

    $this->student2 = Student::factory()->create(['school_id' => $this->school->id]);
    $this->student2->enrollments()->create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year->id,
        'section_id' => $this->section->id,
        'enrolled_at' => now()->toDateString(),
        'status' => 'active',
    ]);

    $this->examiner = User::factory()->create(['school_id' => $this->school->id]);
    $this->examiner->assignRole('examination_officer');

    // Seed a published midterm exam with two subjects.
    $this->exam = Exam::factory()->create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year->id,
        'term_id' => $this->term->id,
        'status' => 'published',
        'weight' => 40,
        'published_at' => now(),
    ]);

    $this->examMath = $this->exam->subjects()->create([
        'subject_id' => $this->math->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100,
        'pass_mark' => 50,
    ]);

    $this->examEng = $this->exam->subjects()->create([
        'subject_id' => $this->eng->id,
        'grade_level_id' => $this->grade->id,
        'max_score' => 100,
        'pass_mark' => 50,
    ]);

    Grade::create([
        'exam_subject_id' => $this->examMath->id,
        'student_id' => $this->student->id,
        'score' => 90,
        'published_at' => now(),
    ]);
    Grade::create([
        'exam_subject_id' => $this->examEng->id,
        'student_id' => $this->student->id,
        'score' => 80,
        'published_at' => now(),
    ]);
    Grade::create([
        'exam_subject_id' => $this->examMath->id,
        'student_id' => $this->student2->id,
        'score' => 70,
        'published_at' => now(),
    ]);
    Grade::create([
        'exam_subject_id' => $this->examEng->id,
        'student_id' => $this->student2->id,
        'score' => 60,
        'published_at' => now(),
    ]);
});

it('generates a report card for a student with weighted averages', function () {
    $response = $this->actingAs($this->examiner)
        ->postJson("/api/v1/report-cards/generate/student/{$this->student->id}", [
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertOk();

    expect((float) $response->json('data.average_score'))->toBe(85.0);
    expect($response->json('data.overall_grade'))->toBe('B');
    expect($response->json('data.entries'))->toHaveCount(2);
});

it('generates for a full section and ranks students', function () {
    $this->actingAs($this->examiner)
        ->postJson('/api/v1/report-cards/generate/section', [
            'section_id' => $this->section->id,
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertOk();

    $cards = ReportCard::all();
    expect($cards)->toHaveCount(2);

    $top = $cards->firstWhere('student_id', $this->student->id);
    $second = $cards->firstWhere('student_id', $this->student2->id);

    expect($top->rank_in_class)->toBe(1);
    expect($second->rank_in_class)->toBe(2);
    expect($top->class_size)->toBe(2);
});

it('publishes report cards for a section', function () {
    $this->actingAs($this->examiner)
        ->postJson('/api/v1/report-cards/generate/section', [
            'section_id' => $this->section->id,
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertOk();

    $response = $this->actingAs($this->examiner)
        ->postJson('/api/v1/report-cards/publish/section', [
            'section_id' => $this->section->id,
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertOk();

    expect($response->json('data.published_count'))->toBe(2);
    expect(ReportCard::where('status', 'published')->count())->toBe(2);
});

it('computes promotion eligibility', function () {
    $this->actingAs($this->examiner)
        ->postJson('/api/v1/report-cards/generate/section', [
            'section_id' => $this->section->id,
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertOk();

    $this->actingAs($this->examiner)
        ->postJson('/api/v1/report-cards/publish/section', [
            'section_id' => $this->section->id,
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertOk();

    $this->actingAs($this->examiner)
        ->getJson("/api/v1/students/{$this->student->id}/promotion-eligibility?academic_year_id={$this->year->id}&pass_mark=50")
        ->assertOk()
        ->assertJsonPath('data.eligible', true);

    $this->actingAs($this->examiner)
        ->getJson("/api/v1/students/{$this->student2->id}/promotion-eligibility?academic_year_id={$this->year->id}&pass_mark=50")
        ->assertOk()
        ->assertJsonPath('data.eligible', true); // 65 avg, both subjects >= 50
});

it('rejects report card generation when no published grades exist', function () {
    $orphan = Student::factory()->create(['school_id' => $this->school->id]);

    $this->actingAs($this->examiner)
        ->postJson("/api/v1/report-cards/generate/student/{$orphan->id}", [
            'academic_year_id' => $this->year->id,
            'term_id' => $this->term->id,
        ])->assertStatus(422);
});
