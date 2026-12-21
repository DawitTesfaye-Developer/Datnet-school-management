<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Refund;
use DomainException;
use Illuminate\Support\Facades\DB;

class RefundService
{
    public function __construct(
        private NumberGenerator $numbers,
        private InvoiceService $invoices,
    ) {}

    public function request(Payment $payment, float $amount, string $reason): Refund
    {
        if (!$payment->isVerified()) {
            throw new DomainException('Only verified payments can be refunded.');
        }
        if ($amount <= 0) {
            throw new DomainException('Refund amount must be positive.');
        }

        $alreadyRefunded = (float) $payment->refunds()
            ->whereIn('status', ['pending', 'approved', 'completed'])
            ->sum('amount');

        if ($alreadyRefunded + $amount > (float) $payment->amount + 0.01) {
            throw new DomainException('Refund would exceed original payment.');
        }

        $refund = Refund::create([
            'school_id' => $payment->school_id,
            'payment_id' => $payment->id,
            'invoice_id' => $payment->invoice_id,
            'student_id' => $payment->student_id,
            'refund_number' => $this->numbers->next(Refund::class, 'refund_number', $payment->school, 'REF'),
            'amount' => $amount,
            'reason' => $reason,
            'status' => 'pending',
            'requested_by' => auth()->id(),
        ]);

        AuditLogger::log('refund.requested', $refund, ['amount' => $amount, 'reason' => $reason]);

        return $refund;
    }

    public function approve(Refund $refund, ?string $notes = null): Refund
    {
        if (!$refund->isPending()) {
            throw new DomainException('Only pending refunds can be approved.');
        }

        $refund->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $notes,
        ]);

        AuditLogger::log('refund.approved', $refund);

        return $refund->fresh();
    }

    public function complete(Refund $refund, ?string $notes = null): Refund
    {
        if ($refund->status !== 'approved') {
            throw new DomainException('Refund must be approved before completing.');
        }

        return DB::transaction(function () use ($refund, $notes) {
            $refund->update([
                'status' => 'completed',
                'completed_at' => now(),
                'notes' => $notes ?? $refund->notes,
            ]);

            $this->invoices->recalculate($refund->invoice);

            AuditLogger::log('refund.completed', $refund);

            return $refund->fresh();
        });
    }

    public function reject(Refund $refund, string $reason): Refund
    {
        if (!$refund->isPending()) {
            throw new DomainException('Only pending refunds can be rejected.');
        }

        $refund->update([
            'status' => 'rejected',
            'notes' => $reason,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        AuditLogger::log('refund.rejected', $refund);

        return $refund->fresh();
    }
}
