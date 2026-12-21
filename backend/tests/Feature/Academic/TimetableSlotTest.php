<?php

use App\Models\GradeLevel;
use App\Models\School;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    $this->school = School::factory()->create();
    $this->manager = User::factory()->create(['school_id' => $this->school->id]);
    $this->manager->assignRole('academic_manager');

    $grade = GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $this->section = Section::factory()->create(['school_id' => $this->school->id, 'grade_level_id' => $grade->id, 'name' => 'A']);
    $this->subject = Subject::factory()->create(['school_id' => $this->school->id, 'code' => 'MATH']);
});

it('creates a timetable slot', function () {
    $this->actingAs($this->manager)->postJson('/api/v1/timetable-slots', [
        'section_id' => $this->section->id,
        'subject_id' => $this->subject->id,
        'day_of_week' => 1,
        'start_time' => '08:00',
        'end_time' => '09:00',
    ])->assertCreated();
});

it('rejects overlapping slots for the same section', function () {
    TimetableSlot::create([
        'school_id' => $this->school->id,
        'section_id' => $this->section->id,
        'subject_id' => $this->subject->id,
        'day_of_week' => 1,
        'start_time' => '08:00',
        'end_time' => '09:00',
    ]);

    $this->actingAs($this->manager)->postJson('/api/v1/timetable-slots', [
        'section_id' => $this->section->id,
        'subject_id' => $this->subject->id,
        'day_of_week' => 1,
        'start_time' => '08:30',
        'end_time' => '09:30',
    ])->assertStatus(422);
});