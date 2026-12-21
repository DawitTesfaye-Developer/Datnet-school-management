<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\RecordPaymentRequest;
use App\Http\Resources\V1\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Payment::class);

        $query = Payment::with(['invoice', 'student']);

        foreach (['invoice_id', 'student_id', 'status', 'method'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }
        if ($request->filled('from')) $query->whereDate('paid_at', '>=', $request->query('from'));
        if ($request->filled('to'))   $query->whereDate('paid_at', '<=', $request->query('to'));

        return PaymentResource::collection($query->orderByDesc('paid_at')->paginate(20));
    }

    public function show(string $id)
    {
        $payment = Payment::with(['invoice', 'student'])->findOrFail($id);
        $this->authorize('view', $payment);

        return new PaymentResource($payment);
    }

    public function store(string $invoiceId, RecordPaymentRequest $request)
    {
        $this->authorize('record', Payment::class);
        $invoice = Invoice::findOrFail($invoiceId);

        try {
            $payment = $this->payments->record(
                $invoice,
                (float) $request->input('amount'),
                $request->input('method'),
                $request->input('reference'),
                $request->input('paid_at'),
                $request->input('notes'),
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new PaymentResource($payment);
    }

    public function verify(string $id, Request $request)
    {
        $payment = Payment::findOrFail($id);
        $this->authorize('verify', $payment);

        try {
            return new PaymentResource($this->payments->verify($payment, $request->input('notes')));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function reverse(string $id, Request $request)
    {
        $payment = Payment::findOrFail($id);
        $this->authorize('reverse', $payment);

        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            return new PaymentResource($this->payments->reverse($payment, $request->input('reason')));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }
}
