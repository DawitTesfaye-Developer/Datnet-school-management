<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\RequestRefundRequest;
use App\Http\Resources\V1\RefundResource;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\RefundService;
use DomainException;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function __construct(private RefundService $refunds) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Refund::class);

        $query = Refund::query();
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        if ($request->filled('student_id')) $query->where('student_id', $request->query('student_id'));

        return RefundResource::collection($query->orderByDesc('created_at')->paginate(20));
    }

    public function store(string $paymentId, RequestRefundRequest $request)
    {
        $this->authorize('request', Refund::class);
        $payment = Payment::findOrFail($paymentId);

        try {
            return new RefundResource($this->refunds->request(
                $payment,
                (float) $request->input('amount'),
                $request->input('reason'),
            ));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function approve(string $id, Request $request)
    {
        $refund = Refund::findOrFail($id);
        $this->authorize('approve', $refund);

        try {
            return new RefundResource($this->refunds->approve($refund, $request->input('notes')));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function complete(string $id, Request $request)
    {
        $refund = Refund::findOrFail($id);
        $this->authorize('complete', $refund);

        try {
            return new RefundResource($this->refunds->complete($refund, $request->input('notes')));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }

    public function reject(string $id, Request $request)
    {
        $refund = Refund::findOrFail($id);
        $this->authorize('approve', $refund);

        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            return new RefundResource($this->refunds->reject($refund, $request->input('reason')));
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }
    }
}
