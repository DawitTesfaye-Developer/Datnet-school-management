<?php

namespace App\Services;

use App\Models\BookCopy;
use App\Models\LibraryLoan;
use DomainException;
use Illuminate\Support\Facades\DB;

class LibraryService
{
    public function __construct(private NumberGenerator $numbers) {}

    /**
     * Issue a book copy to a student. Sets copy status to 'borrowed' and creates the loan.
     */
    public function issueLoan(string $bookCopyId, string $studentId, string $dueAt, ?string $notes = null): LibraryLoan
    {
        return DB::transaction(function () use ($bookCopyId, $studentId, $dueAt, $notes) {
            $copy = BookCopy::lockForUpdate()->findOrFail($bookCopyId);
            if ($copy->status !== 'available') {
                throw new DomainException("Book copy is not available (status: {$copy->status}).");
            }

            $loan = LibraryLoan::create([
                'school_id' => $copy->school_id,
                'book_copy_id' => $copy->id,
                'student_id' => $studentId,
                'borrowed_at' => now(),
                'due_at' => $dueAt,
                'status' => 'active',
                'notes' => $notes,
                'issued_by' => auth()->id(),
            ]);

            $copy->update(['status' => 'borrowed']);

            AuditLogger::log('library.loan.issued', $loan);

            return $loan->load(['bookCopy', 'student']);
        });
    }

    /**
     * Return a loan. Calculates fine if returned past due date.
     * Fine rate: 10 ETB per day late (configurable via arg).
     */
    public function returnLoan(LibraryLoan $loan, float $finePerDay = 10.0): LibraryLoan
    {
        if ($loan->status !== 'active') {
            throw new DomainException('This loan is not active.');
        }

        return DB::transaction(function () use ($loan, $finePerDay) {
            $returnedAt = now();
            $fine = 0.0;

            if ($returnedAt->gt($loan->due_at)) {
                $daysLate = $loan->due_at->diffInDays($returnedAt, false);
                $daysLate = (int) ceil(max(0, $daysLate));
                $fine = round($daysLate * $finePerDay, 2);
            }

            $loan->update([
                'returned_at' => $returnedAt,
                'status' => 'returned',
                'fine_amount' => $fine,
                'received_by' => auth()->id(),
            ]);

            $loan->bookCopy->update(['status' => 'available']);

            AuditLogger::log('library.loan.returned', $loan, ['fine' => $fine]);

            return $loan->load(['bookCopy', 'student']);
        });
    }
}
