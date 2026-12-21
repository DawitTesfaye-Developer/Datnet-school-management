<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StorePayrollPeriodRequest;
use App\Http\Resources\V1\PayrollPeriodResource;
use App\Models\PayrollPeriod;
use App\Services\PayrollService;
use App\Support\SchoolContext;
use DomainException;
use Illuminate\Http\Request;

class PayrollPeriodController extends Controller
{
    public function __construct(private PayrollService $payroll) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', PayrollPeriod::class);
        $query = PayrollPeriod::withCount('payslips')->orderByDesc('start_date');
        if ($request->filled('status')) $query->where('status', $request->query('status'));
        return PayrollPeriodResource::collection($query->paginate(20));
    }

    public function show(string $id)
    {
        $p = PayrollPeriod::with(['payslips.employee', 'payslips.items'])->findOrFail($id);
        $this->authorize('view', $p);
        return new PayrollPeriodResource($p);
    }

    public function store(StorePayrollPeriodRequest $request)
    {
        $this->authorize('create', PayrollPeriod::class);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $period = PayrollPeriod::create(array_merge($request->validated(), [
            'school_id' => $school->id,
            'status' => 'draft',
        ]));

        return new PayrollPeriodResource($period);
    }

    public function update(StorePayrollPeriodRequest $request, string $id)
    {
        $period = PayrollPeriod::findOrFail($id);
        $this->authorize('update', $period);
        $period->update($request->validated());
        return new PayrollPeriodResource($period);
    }

    public function destroy(string $id)
    {
        $period = PayrollPeriod::findOrFail($id);
        $this->authorize('delete', $period);
        $period->delete();
        return response()->noContent();
    }

    public function generate(string $id)
    {
        $period = PayrollPeriod::findOrFail($id);
        $this->authorize('generate', $period);

        try {
            $count = $this->payroll->generatePayslips($period);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json([
            'data' => [
                'generated_count' => $count,
                'period' => new PayrollPeriodResource($period->fresh('payslips')),
            ],
        ]);
    }

    public function close(string $id)
    {
        $period = PayrollPeriod::findOrFail($id);
        $this->authorize('close', $period);

        try {
            $period = $this->payroll->closePeriod($period);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new PayrollPeriodResource($period->load('payslips'));
    }

    public function summary(string $id)
    {
        $period = PayrollPeriod::findOrFail($id);
        $this->authorize('view', $period);

        return response()->json(['data' => $this->payroll->periodSummary($period)]);
    }
}
