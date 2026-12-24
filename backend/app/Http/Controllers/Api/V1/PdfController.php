<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\User;
use App\Services\PdfService;

class PdfController extends Controller
{
    public function __construct(private PdfService $pdf) {}

    public function reportCard(string $id)
    {
        $card = ReportCard::with(['student', 'academicYear', 'term', 'section.gradeLevel'])
            ->findOrFail($id);

        abort_unless($this->canAccessStudent(auth()->user(), $card->student), 403);

        $filename = 'report-card-'
            .($card->student?->student_number ?? $card->id).'-'
            .str_replace([' ', '/'], '-', $card->term?->name ?? $card->academicYear?->name ?? 'term')
            .'.pdf';

        return $this->pdf->reportCard($card)->download($filename);
    }

    public function invoice(string $id)
    {
        $invoice = Invoice::with('student')->findOrFail($id);
        abort_unless($this->canAccessStudent(auth()->user(), $invoice->student), 403);

        $filename = 'invoice-'.$invoice->invoice_number.'.pdf';
        return $this->pdf->invoice($invoice)->download($filename);
    }

    public function receipt(string $id)
    {
        $payment = Payment::with('student')->findOrFail($id);
        abort_unless($this->canAccessStudent(auth()->user(), $payment->student), 403);

        $filename = 'receipt-'.$payment->payment_number.'.pdf';
        return $this->pdf->receipt($payment)->download($filename);
    }

    /**
     * Authorize access to a PDF tied to a specific student:
     *   - super_admin → always
     *   - same-school staff with a relevant permission → allowed
     *   - the student themselves → allowed
     *   - a parent linked to that student → allowed
     */
    private function canAccessStudent(?User $user, ?Student $student): bool
    {
        if (!$user || !$student) return false;
        if ($user->hasRole('super_admin')) return true;
        if ($user->school_id !== $student->school_id) return false;

        if ($user->hasAnyPermission(['exam.view', 'invoice.view', 'student.view'])) {
            return true;
        }

        if ($student->user_id === $user->id) return true;

        if ($user->hasRole('parent')) {
            $guardian = Guardian::where('user_id', $user->id)->first();
            if ($guardian && $guardian->students()->where('student_id', $student->id)->exists()) {
                return true;
            }
        }

        return false;
    }
}
