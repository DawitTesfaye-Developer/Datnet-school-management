<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreInvoiceRequest;
use App\Http\Resources\V1\InvoiceResource;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\Section;
use App\Models\Student;
use App\Services\InvoiceService;
use DomainException;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $invoices) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::with(['student', 'items', 'term']);

        foreach (['student_id', 'status', 'academic_year_id', 'term_id'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }

        return InvoiceResource::collection($query->orderByDesc('issued_date')->paginate(20));
    }

    public function show(string $id)
    {
        $invoice = Invoice::with(['student', 'items', 'payments', 'term'])->findOrFail($id);
        $this->authorize('view', $invoice);

        return new InvoiceResource($invoice);
    }

    public function store(StoreInvoiceRequest $request)
    {
        $this->authorize('create', Invoice::class);

        $structure = FeeStructure::findOrFail($request->input('fee_structure_id'));

        try {
            if ($request->filled('section_id')) {
                $section = Section::findOrFail($request->input('section_id'));
                $count = $this->invoices->generateForSection(
                    $section,
                    $structure,
                    $request->input('term_id'),
                    $request->input('due_date'),
                );
                return response()->json(['data' => ['created' => $count]]);
            }

            $student = Student::findOrFail($request->input('student_id'));
            $invoice = $this->invoices->generateFromFeeStructure(
                $structure,
                $student,
                $request->input('term_id'),
                $request->input('due_date'),
            );
            return new InvoiceResource($invoice);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function void(string $id, Request $request)
    {
        $invoice = Invoice::findOrFail($id);
        $this->authorize('void', $invoice);

        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            return new InvoiceResource($this->invoices->void($invoice, $request->input('reason')));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        $invoice = Invoice::findOrFail($id);
        $this->authorize('delete', $invoice);
        $invoice->delete();

        return response()->noContent();
    }
}
