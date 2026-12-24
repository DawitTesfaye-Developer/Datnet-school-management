<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportCard;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfService
{
    /** Render a report card as a PDF download. */
    public function reportCard(ReportCard $card): \Barryvdh\DomPDF\PDF
    {
        $card->load([
            'student', 'term', 'academicYear',
            'section.gradeLevel', 'entries.subject',
        ]);

        return Pdf::loadView('pdf.report-card', ['card' => $card])
            ->setPaper('A4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');
    }

    /** Render an invoice as a PDF download. */
    public function invoice(Invoice $invoice): \Barryvdh\DomPDF\PDF
    {
        $invoice->load(['student', 'items', 'academicYear', 'payments', 'term']);

        return Pdf::loadView('pdf.invoice', ['invoice' => $invoice])
            ->setPaper('A4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');
    }

    /** Render a payment receipt as a PDF download. */
    public function receipt(Payment $payment): \Barryvdh\DomPDF\PDF
    {
        $payment->load(['student', 'invoice', 'recorder', 'verifier']);

        return Pdf::loadView('pdf.receipt', ['payment' => $payment])
            ->setPaper('A5', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');
    }
}
