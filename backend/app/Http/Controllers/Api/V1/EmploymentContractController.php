<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreContractRequest;
use App\Http\Resources\V1\EmploymentContractResource;
use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class EmploymentContractController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', EmploymentContract::class);

        $query = EmploymentContract::with('employee');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->query('employee_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return EmploymentContractResource::collection(
            $query->latest('start_date')->paginate(20)
        );
    }

    public function store(StoreContractRequest $request)
    {
        $this->authorize('create', EmploymentContract::class);

        $employee = Employee::findOrFail($request->input('employee_id'));

        // Only one active contract per employee at a time.
        $hasActive = $employee->contracts()->where('status', 'active')->exists();
        abort_if($hasActive, 422, 'Employee already has an active contract.');

        $contract = EmploymentContract::create($request->validated());

        AuditLogger::log('contract.created', $contract);

        return new EmploymentContractResource($contract->load('employee'));
    }

    public function show(string $id)
    {
        $contract = EmploymentContract::with('employee')->findOrFail($id);
        $this->authorize('view', $contract);

        return new EmploymentContractResource($contract);
    }

    public function update(string $id, StoreContractRequest $request)
    {
        $contract = EmploymentContract::findOrFail($id);
        $this->authorize('update', $contract);

        $contract->update($request->validated());

        return new EmploymentContractResource($contract->fresh('employee'));
    }

    public function destroy(string $id)
    {
        $contract = EmploymentContract::findOrFail($id);
        $this->authorize('delete', $contract);

        $contract->delete();

        return response()->noContent();
    }
}