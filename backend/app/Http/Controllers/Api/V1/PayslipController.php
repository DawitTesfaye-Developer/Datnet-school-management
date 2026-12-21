<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\PayPayslipRequest;
use App\Http\Resources\V1\PayslipResource;
use App\Models\Payslip;
use App\Services\PayrollService;
use DomainException;
use Illuminate\Http\Request;

class PayslipController extends Controller
{
    public function __construct(private PayrollService $payroll) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Payslip::class);
        $query = Payslip::with(['employee', 'payrollPeriod', 'items']);
        foreach (['employee_id', 'payroll_period_id', 'status'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }
        return PayslipResource::collection($query->orderByDesc('created_at')->paginate(20));
    }

    public function show(string $id)
    {
        $slip = Payslip::with(['employee', 'payrollPeriod', 'items'])->findOrFail($id);
        $this->authorize('view', $slip);
        return new PayslipResource($slip);
    }

    public function pay(string $id, PayPayslipRequest $request)
    {
        $slip = Payslip::with('payrollPeriod')->findOrFail($id);
        $this->authorize('pay', $slip);

        try {
            $slip = $this->payroll->payPayslip(
                $slip,
                $request->input('payment_method'),
                $request->input('notes'),
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new PayslipResource($slip);
    }

    public function destroy(string $id)
    {
        $slip = Payslip::with('payrollPeriod')->findOrFail($id);
        $this->authorize('delete', $slip);
        $slip->delete();
        return response()->noContent();
    }

    public function forEmployee(string $employeeId)
    {
        $this->authorize('viewAny', Payslip::class);
        $slips = Payslip::where('employee_id', $employeeId)
            ->with(['payrollPeriod', 'items'])
            ->orderByDesc('created_at')->get();
        return PayslipResource::collection($slips);
    }
}
