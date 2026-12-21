<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use DomainException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        private NumberGenerator $numbers,
        private InvoiceService $invoices,
    ) {}

    public function record(
        Invoice $invoice,
        float $amount,
        string $method,
        ?string $reference,
        ?string $paidAt = null,
        ?string $notes = null
    ): Payment {
        if ($invoice->isVoid()) {
            throw new DomainException('Cannot record payment against a voided invoice.');
        }
        if ($amount <= 0) {
            throw new DomainException('Payment amount must be positive.');
        }

        $currentBalance = (float) $invoice->balance;
        if ($amount > $currentBalance + 0.01) {
            throw new DomainException("Payment ($amount) exceeds invoice balance ($currentBalance).");
        }

        return DB::transaction(function () use ($invoice, $amount, $method, $reference, $paidAt, $notes) {
            $payment = Payment::create([
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->id,
                'student_id' => $invoice->student_id,
                'payment_number' => $this->numbers->next(Payment::class, 'payment_number', $invoice->school, 'PAY'),
                'amount' => $amount,
                'currency' => $invoice->currency,
                'method' => $method,
                'reference' => $reference,
                'paid_at' => $paidAt ? now()->parse($paidAt) : now(),
                'status' => 'pending',
                'recorded_by' => auth()->id(),
                'notes' => $notes,
            ]);

            AuditLogger::log('payment.recorded', $payment, ['amount' => $amount]);

            return $payment->load(['invoice', 'student']);
        });
    }

    public function verify(Payment $payment, ?string $notes = null): Payment
    {
        if (!$payment->isPending()) {
            throw new DomainException('Only pending payments can be verified.');
        }

        return DB::transaction(function () use ($payment, $notes) {
            $payment->update([
                'status' => 'verified',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
                'notes' => $notes ?? $payment->notes,
            ]);

            $this->invoices->recalculate($payment->invoice);

            AuditLogger::log('payment.verified', $payment);

            return $payment->load(['invoice', 'student']);
        });
    }

    /** Non-destructive reversal — the payment row stays, status becomes 'reversed'. */
    public function reverse(Payment $payment, string $reason): Payment
    {
        if (!$payment->isVerified()) {
            throw new DomainException('Only verified payments can be reversed.');
        }

        return DB::transaction(function () use ($payment, $reason) {
            $payment->update([
                'status' => 'reversed',
                'notes' => trim(($payment->notes ? $payment->notes."\n" : '')."[REVERSED] $reason"),
            ]);

            $this->invoices->recalculate($payment->invoice);

            AuditLogger::log('payment.reversed', $payment, ['reason' => $reason]);

            return $payment->load(['invoice', 'student']);
        });
    }
}
