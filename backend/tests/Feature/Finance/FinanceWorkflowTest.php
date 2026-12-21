<?php

use App\Models\AcademicYear;
use App\Models\FeeStructure;
use App\Models\GradeLevel;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\RolePermissionSeeder::class);

    $this->school = School::factory()->create(['code' => 'SCH01']);
    $this->year = AcademicYear::factory()->create(['school_id' => $this->school->id, 'is_current' => true]);

    $this->finance = User::factory()->create(['school_id' => $this->school->id]);
    $this->finance->assignRole('finance_manager');

    $this->student = Student::factory()->create(['school_id' => $this->school->id]);

    // Create a fee structure with two items: 500 + 300 = 800 total
    $this->structure = FeeStructure::create([
        'school_id' => $this->school->id,
        'academic_year_id' => $this->year->id,
        'name' => 'Term 1 Fees',
        'is_active' => true,
    ]);
    $this->structure->items()->createMany([
        ['category' => 'tuition', 'name' => 'Tuition', 'amount' => 500, 'currency' => 'ETB'],
        ['category' => 'transport', 'name' => 'Bus', 'amount' => 300, 'currency' => 'ETB'],
    ]);
});

it('generates an invoice from a fee structure', function () {
    $response = $this->actingAs($this->finance)->postJson('/api/v1/invoices', [
        'student_id' => $this->student->id,
        'fee_structure_id' => $this->structure->id,
    ])->assertCreated();

    $response->assertJsonPath('data.total', '800.00')
             ->assertJsonPath('data.balance', '800.00')
             ->assertJsonPath('data.status', 'sent');
    expect($response->json('data.invoice_number'))->toStartWith('SCH01-INV-');
    expect($response->json('data.items'))->toHaveCount(2);
});

it('records a payment, verifies it, and updates the invoice balance', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = $this->actingAs($this->finance)->postJson("/api/v1/invoices/{$invoice->id}/payments", [
        'amount' => 500,
        'method' => 'cash',
    ])->assertCreated()->json('data');

    // Pending payment doesn't affect balance
    expect($invoice->fresh()->balance)->toBe('800.00');

    $this->actingAs($this->finance)->postJson("/api/v1/payments/{$payment['id']}/verify")
        ->assertOk()->assertJsonPath('data.status', 'verified');

    expect($invoice->fresh()->balance)->toBe('300.00');
    expect($invoice->fresh()->status)->toBe('partial');
});

it('rejects payment exceeding invoice balance', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $this->actingAs($this->finance)->postJson("/api/v1/invoices/{$invoice->id}/payments", [
        'amount' => 999,
        'method' => 'cash',
    ])->assertStatus(422);
});

it('marks the invoice paid when fully settled', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = app(\App\Services\PaymentService::class)->record($invoice, 800, 'cash', null);
    app(\App\Services\PaymentService::class)->verify($payment);

    expect($invoice->fresh()->status)->toBe('paid');
    expect($invoice->fresh()->balance)->toBe('0.00');
});

it('reverses a verified payment non-destructively', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = app(\App\Services\PaymentService::class)->record($invoice, 400, 'cash', null);
    app(\App\Services\PaymentService::class)->verify($payment);
    expect($invoice->fresh()->balance)->toBe('400.00');

    $this->actingAs($this->finance)->postJson("/api/v1/payments/{$payment->id}/reverse", [
        'reason' => 'Bank bounce',
    ])->assertOk()->assertJsonPath('data.status', 'reversed');

    expect($invoice->fresh()->balance)->toBe('800.00');
    expect($payment->fresh()->status)->toBe('reversed');
    expect(Payment::where('id', $payment->id)->exists())->toBeTrue(); // never deleted
});

it('runs the full refund workflow', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = app(\App\Services\PaymentService::class)->record($invoice, 800, 'bank_transfer', 'REF001');
    app(\App\Services\PaymentService::class)->verify($payment);
    expect($invoice->fresh()->status)->toBe('paid');

    // Request refund
    $refund = $this->actingAs($this->finance)->postJson("/api/v1/payments/{$payment->id}/refunds", [
        'amount' => 200,
        'reason' => 'Overpayment',
    ])->assertCreated()->json('data');

    expect($invoice->fresh()->balance)->toBe('0.00'); // pending refund doesn't change balance

    // Approve
    $this->actingAs($this->finance)->postJson("/api/v1/refunds/{$refund['id']}/approve")
        ->assertOk()->assertJsonPath('data.status', 'approved');

    // Complete
    $this->actingAs($this->finance)->postJson("/api/v1/refunds/{$refund['id']}/complete")
        ->assertOk()->assertJsonPath('data.status', 'completed');

    expect($invoice->fresh()->balance)->toBe('200.00');
    expect($invoice->fresh()->status)->toBe('partial');
});

it('rejects refund exceeding original payment', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = app(\App\Services\PaymentService::class)->record($invoice, 400, 'cash', null);
    app(\App\Services\PaymentService::class)->verify($payment);

    $this->actingAs($this->finance)->postJson("/api/v1/payments/{$payment->id}/refunds", [
        'amount' => 500,
        'reason' => 'Test',
    ])->assertStatus(422);
});

it('voids an unpaid invoice', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $this->actingAs($this->finance)->postJson("/api/v1/invoices/{$invoice->id}/void", [
        'reason' => 'Issued in error',
    ])->assertOk()->assertJsonPath('data.status', 'void');
});

it('refuses to void a paid invoice', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = app(\App\Services\PaymentService::class)->record($invoice, 800, 'cash', null);
    app(\App\Services\PaymentService::class)->verify($payment);

    $this->actingAs($this->finance)->postJson("/api/v1/invoices/{$invoice->id}/void", [
        'reason' => 'Try anyway',
    ])->assertStatus(422);
});

it('generates a student statement with totals', function () {
    $invoice = app(\App\Services\InvoiceService::class)
        ->generateFromFeeStructure($this->structure, $this->student);

    $payment = app(\App\Services\PaymentService::class)->record($invoice, 300, 'cash', null);
    app(\App\Services\PaymentService::class)->verify($payment);

    $response = $this->actingAs($this->finance)
        ->getJson("/api/v1/students/{$this->student->id}/statement")
        ->assertOk();

    $response->assertJsonPath('data.totals.billed', 800)
             ->assertJsonPath('data.totals.paid', 300)
             ->assertJsonPath('data.totals.outstanding', 500);
});

it('rejects invoice generation for inactive fee structure', function () {
    $this->structure->update(['is_active' => false]);

    $this->actingAs($this->finance)->postJson('/api/v1/invoices', [
        'student_id' => $this->student->id,
        'fee_structure_id' => $this->structure->id,
    ])->assertStatus(422);
});

it('denies finance access to teachers', function () {
    $teacher = User::factory()->create(['school_id' => $this->school->id]);
    $teacher->assignRole('teacher');

    $this->actingAs($teacher)->getJson('/api/v1/invoices')->assertForbidden();
});
