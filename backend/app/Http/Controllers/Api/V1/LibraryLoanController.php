<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreLibraryLoanRequest;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use DomainException;
use App\Http\Resources\V1\LibraryLoanResource;
use App\Models\LibraryLoan;

class LibraryLoanController extends BaseCrudController
{
    public function __construct(private LibraryService $library) {}

    public function store()
    {
        $this->authorize('create', LibraryLoan::class);
        $request = app(StoreLibraryLoanRequest::class);

        try {
            $loan = $this->library->issueLoan(
                $request->input('book_copy_id'),
                $request->input('student_id'),
                $request->input('due_at'),
                $request->input('notes'),
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new LibraryLoanResource($loan);
    }

    public function returnLoan(string $id, Request $request)
    {
        $loan = LibraryLoan::findOrFail($id);
        $this->authorize('update', $loan);

        try {
            $loan = $this->library->returnLoan($loan);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new LibraryLoanResource($loan);
    }

    protected function modelClass(): string { return LibraryLoan::class; }
    protected function resourceClass(): string { return LibraryLoanResource::class; }
    protected function storeRequestClass(): string { return StoreLibraryLoanRequest::class; }
    protected function updateRequestClass(): string { return StoreLibraryLoanRequest::class; }
    protected function with(): array { return ['bookCopy', 'student']; }
    protected function filterable(): array { return ['status', 'student_id']; }
}
