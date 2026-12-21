<?php

namespace App\Services;

use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Section;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(private NumberGenerator $numbers) {}

    public function generateFromFeeStructure(
        FeeStructure $structure,
        Student $student,
        ?string $termId = null,
        ?string $dueDate = null
    ): Invoice {
        if (!$structure->is_active) {
            throw new DomainException('Fee structure is not active.');
        }

        $items = $structure->items()->get();
        if ($items->isEmpty()) {
            throw new DomainException('Fee structure has no items.');
        }

        return DB::transaction(function () use ($structure, $student, $termId, $dueDate, $items) {
            $subtotal = (float) $items->sum('amount');
            $discount = 0.0;
            $total = $subtotal - $discount;

            $school = $structure->school;

            $invoice = Invoice::create([
                'school_id' => $structure->school_id,
                'student_id' => $student->id,
                'academic_year_id' => $structure->academic_year_id,
                'term_id' => $termId,
                'fee_structure_id' => $structure->id,
                'invoice_number' => $this->numbers->next(Invoice::class, 'invoice_number', $school, 'INV'),
                'issued_date' => now()->toDateString(),
                'due_date' => $dueDate ?? now()->addDays(30)->toDateString(),
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'total' => $total,
                'paid_amount' => 0,
                'balance' => $total,
                'currency' => $items->first()->currency ?? 'ETB',
                'status' => 'sent',
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'fee_structure_item_id' => $item->id,
                    'description' => $item->name,
                    'quantity' => 1,
                    'unit_price' => $item->amount,
                    'line_total' => $item->amount,
                    'discount' => 0,
                ]);
            }

            AuditLogger::log('invoice.generated', $invoice);

            return $invoice->load(['items', 'student']);
        });
    }

    /** Generate invoices for every active student in a section. Returns count created. */
    public function generateForSection(
        Section $section,
        FeeStructure $structure,
        ?string $termId = null,
        ?string $dueDate = null
    ): int {
        $studentIds = $section->enrollments()
            ->where('academic_year_id', $structure->academic_year_id)
            ->where('status', 'active')
            ->pluck('student_id');

        $created = 0;
        foreach (Student::whereIn('id', $studentIds)->get() as $student) {
            // Skip if already invoiced for this structure+term.
            $exists = Invoice::where('student_id', $student->id)
                ->where('fee_structure_id', $structure->id)
                ->where('term_id', $termId)
                ->exists();
            if ($exists) continue;

            $this->generateFromFeeStructure($structure, $student, $termId, $dueDate);
            $created++;
        }

        return $created;
    }

    /** Recompute subtotal/total/paid/balance/status from items + payments + refunds. */
    public function recalculate(Invoice $invoice): Invoice
    {
        $subtotal = (float) $invoice->items()->sum('line_total');
        $discount = (float) $invoice->items()->sum('discount');
        $total = $subtotal - $discount;

        $paid = (float) $invoice->payments()->where('status', 'verified')->sum('amount');
        $refunded = (float) $invoice->refunds()->where('status', 'completed')->sum('amount');
        $netPaid = $paid - $refunded;
        $balance = $total - $netPaid;

        $status = $invoice->status;
        if ($status !== 'void') {
            if ($balance <= 0.01) $status = 'paid';
            elseif ($netPaid > 0.01) $status = 'partial';
            else $status = 'sent';
        }

        $invoice->update([
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'total' => $total,
            'paid_amount' => $netPaid,
            'balance' => max($balance, 0),
            'status' => $status,
        ]);

        return $invoice->fresh();
    }

    public function void(Invoice $invoice, string $reason): Invoice
    {
        if ($invoice->isVoid()) {
            throw new DomainException('Invoice is already void.');
        }
        if ($invoice->isPaid()) {
            throw new DomainException('Cannot void a paid invoice — refund first.');
        }

        $invoice->update(['status' => 'void', 'notes' => trim(($invoice->notes ? $invoice->notes."\n" : '')."[VOID] $reason")]);

        AuditLogger::log('invoice.voided', $invoice, ['reason' => $reason]);

        return $invoice->fresh();
    }
}
