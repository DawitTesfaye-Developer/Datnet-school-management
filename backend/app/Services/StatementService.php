<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Student;

class StatementService
{
    /**
     * Aggregated student statement for a period.
     * Returns invoices, payments, refunds, and totals.
     */
    public function forStudent(Student $student, ?string $from = null, ?string $to = null): array
    {
        $invoiceQuery = Invoice::where('student_id', $student->id)->with(['items']);
        $paymentQuery = Payment::where('student_id', $student->id);
        $refundQuery = \App\Models\Refund::where('student_id', $student->id)->where('status', 'completed');

        if ($from) {
            $invoiceQuery->whereDate('issued_date', '>=', $from);
            $paymentQuery->whereDate('paid_at', '>=', $from);
            $refundQuery->whereDate('completed_at', '>=', $from);
        }
        if ($to) {
            $invoiceQuery->whereDate('issued_date', '<=', $to);
            $paymentQuery->whereDate('paid_at', '<=', $to);
            $refundQuery->whereDate('completed_at', '<=', $to);
        }

        $invoices = $invoiceQuery->orderBy('issued_date')->get();
        $payments = $paymentQuery->orderBy('paid_at')->get();
        $refunds = $refundQuery->orderBy('completed_at')->get();

        $totalBilled = (float) $invoices->where('status', '!=', 'void')->sum('total');
        $totalPaid = (float) $payments->where('status', 'verified')->sum('amount');
        $totalRefunded = (float) $refunds->sum('amount');
        $totalDiscount = (float) $invoices->where('status', '!=', 'void')->sum('discount_total');
        $outstanding = $totalBilled - $totalPaid + $totalRefunded;

        return [
            'student' => [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'full_name' => trim("{$student->first_name} {$student->middle_name} {$student->last_name}"),
            ],
            'period' => ['from' => $from, 'to' => $to],
            'totals' => [
                'billed' => round($totalBilled, 2),
                'paid' => round($totalPaid, 2),
                'refunded' => round($totalRefunded, 2),
                'discount' => round($totalDiscount, 2),
                'outstanding' => round($outstanding, 2),
            ],
            'invoices' => $invoices,
            'payments' => $payments,
            'refunds' => $refunds,
        ];
    }
}
