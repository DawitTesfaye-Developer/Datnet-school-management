<?php

use App\Models\AcademicYear;
use App\Models\Asset;
use App\Models\AssetAllocation;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\DisciplineAction;
use App\Models\DisciplineIncident;
use App\Models\Employee;
use App\Models\GradeLevel;
use App\Models\LibraryLoan;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentTransportAssignment;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create();
    $this->year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);
    $grade = GradeLevel::factory()->create(['school_id' => $this->school->id, 'level' => 9]);
    $this->section = Section::factory()->create(['school_id' => $this->school->id, 'grade_level_id' => $grade->id, 'name' => 'A']);
    $this->student = Student::factory()->create(['school_id' => $this->school->id]);

    $this->director = User::factory()->create(['school_id' => $this->school->id]);
    $this->director->assignRole('school_director');

    $this->teacher = User::factory()->create(['school_id' => $this->school->id]);
    $this->teacher->assignRole('teacher');
});

it('runs the full library loan workflow', function () {
    // Create book
    $book = $this->actingAs($this->director)->postJson('/api/v1/books', [
        'title' => 'Introduction to Algorithms',
        'author' => 'CLRS',
        'isbn' => '978-0262046305',
        'category' => 'Computer Science',
    ])->assertCreated()->json('data');

    // Create copy
    $copy = $this->actingAs($this->director)->postJson('/api/v1/book-copies', [
        'book_id' => $book['id'],
        'copy_code' => 'CP-001',
        'status' => 'available',
    ])->assertCreated()->json('data');

    // Issue loan
    $loan = $this->actingAs($this->director)->postJson('/api/v1/library-loans', [
        'book_copy_id' => $copy['id'],
        'student_id' => $this->student->id,
        'due_at' => now()->addDays(14)->toIso8601String(),
    ])->assertCreated()->json('data');

    expect($loan['status'])->toBe('active');
    expect(BookCopy::find($copy['id'])->status)->toBe('borrowed');

    // Return loan
    $returned = $this->actingAs($this->director)
        ->postJson("/api/v1/library-loans/{$loan['id']}/return")
        ->assertOk()->json('data');

    expect($returned['status'])->toBe('returned');
    expect((float) $returned['fine_amount'])->toBe(0.0);
    expect(BookCopy::find($copy['id'])->status)->toBe('available');
});

it('rejects issuing a loan when copy is already borrowed', function () {
    $book = Book::create(['school_id' => $this->school->id, 'title' => 'Test']);
    $copy = BookCopy::create(['school_id' => $this->school->id, 'book_id' => $book->id, 'copy_code' => 'C1', 'status' => 'borrowed']);

    $this->actingAs($this->director)->postJson('/api/v1/library-loans', [
        'book_copy_id' => $copy->id,
        'student_id' => $this->student->id,
        'due_at' => now()->addDays(7)->toIso8601String(),
    ])->assertStatus(422);
});

it('creates a transport route with vehicle and assigns a student', function () {
    $vehicle = $this->actingAs($this->director)->postJson('/api/v1/vehicles', [
        'plate_number' => 'AA-12345',
        'model' => 'Toyota Coaster',
        'capacity' => 30,
    ])->assertCreated()->json('data');

    $route = $this->actingAs($this->director)->postJson('/api/v1/transport-routes', [
        'name' => 'Route 1 — Bole',
        'vehicle_id' => $vehicle['id'],
        'driver_name' => 'Abebe',
        'driver_phone' => '+251911223344',
        'fee_amount' => 800,
        'is_active' => true,
    ])->assertCreated()->json('data');

    $assignment = $this->actingAs($this->director)->postJson('/api/v1/student-transport', [
        'student_id' => $this->student->id,
        'route_id' => $route['id'],
        'academic_year_id' => $this->year->id,
        'fee_amount' => 800,
        'is_active' => true,
    ])->assertCreated()->json('data');

    expect(StudentTransportAssignment::count())->toBe(1);
    expect($assignment['fee_amount'])->toBe('800.00');
});

it('creates an asset and allocates it to an employee', function () {
    $employee = Employee::factory()->create(['school_id' => $this->school->id, 'status' => 'active']);

    $asset = $this->actingAs($this->director)->postJson('/api/v1/assets', [
        'name' => 'Dell Laptop',
        'code' => 'LAP-001',
        'category' => 'IT Equipment',
        'purchase_price' => 45000,
        'condition' => 'new',
        'status' => 'available',
    ])->assertCreated()->json('data');

    $allocation = $this->actingAs($this->director)->postJson('/api/v1/asset-allocations', [
        'asset_id' => $asset['id'],
        'employee_id' => $employee->id,
        'notes' => 'Assigned for teaching use',
    ])->assertCreated()->json('data');

    expect(AssetAllocation::count())->toBe(1);
    expect($allocation['employee_id'])->toBe($employee->id);
});

it('reports a discipline incident and records an action', function () {
    $incident = $this->actingAs($this->director)->postJson('/api/v1/discipline-incidents', [
        'student_id' => $this->student->id,
        'occurred_at' => now()->toIso8601String(),
        'incident_type' => 'minor',
        'category' => 'Disruptive behavior',
        'title' => 'Talking during exam',
        'description' => 'Student was talking repeatedly during the midterm exam.',
        'severity_points' => 2,
    ])->assertCreated()->json('data');

    expect($incident['status'])->toBe('reported');

    $action = $this->actingAs($this->director)->postJson('/api/v1/discipline-actions', [
        'incident_id' => $incident['id'],
        'action_type' => 'warning',
        'description' => 'Verbal warning issued to student.',
    ])->assertCreated()->json('data');

    expect(DisciplineAction::count())->toBe(1);
    expect($action['action_type'])->toBe('warning');
});

it('denies library access to teachers', function () {
    $this->actingAs($this->teacher)->postJson('/api/v1/books', [
        'title' => 'Test',
    ])->assertForbidden();
});
