<?php

use App\Models\AcademicYear;
use App\Models\School;
use App\Support\SchoolContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('scopes school-owned models to the active school context', function () {
    $schoolA = School::factory()->create();
    $schoolB = School::factory()->create();

    $yearA = AcademicYear::factory()->create(['school_id' => $schoolA->id, 'name' => 'A-2025']);
    $yearB = AcademicYear::factory()->create(['school_id' => $schoolB->id, 'name' => 'B-2025']);

    // Context A: only A's data is visible.
    app(SchoolContext::class)->set($schoolA);
    expect(AcademicYear::pluck('id')->all())->toBe([$yearA->id]);

    // Context B: only B's data is visible.
    app(SchoolContext::class)->set($schoolB);
    expect(AcademicYear::pluck('id')->all())->toBe([$yearB->id]);

    // No context: all rows visible (platform/super_admin view).
    app(SchoolContext::class)->clear();
    expect(AcademicYear::count())->toBe(2);
});

it('auto-fills school_id on create when a context is active', function () {
    $school = School::factory()->create();

    app(SchoolContext::class)->set($school);

    $year = AcademicYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
    ]);

    expect($year->school_id)->toBe($school->id);
});