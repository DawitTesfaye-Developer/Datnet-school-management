<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreEmployeeRequest;
use App\Http\Requests\V1\UpdateEmployeeRequest;
use App\Http\Resources\V1\EmployeeResource;
use App\Models\Employee;
use App\Models\School;
use App\Services\AuditLogger;
use App\Services\NumberGenerator;
use App\Support\SchoolContext;
use Illuminate\Support\Facades\DB;

class EmployeeController extends BaseCrudController
{
    protected function modelClass(): string { return Employee::class; }
    protected function resourceClass(): string { return EmployeeResource::class; }
    protected function storeRequestClass(): string { return StoreEmployeeRequest::class; }
    protected function updateRequestClass(): string { return UpdateEmployeeRequest::class; }
    protected function with(): array { return ['department', 'activeContract']; }
    protected function filterable(): array { return ['status', 'department_id', 'position']; }
    protected function defaultSort(): string { return 'last_name'; }

    public function store()
    {
        $this->authorize('create', Employee::class);
        $request = app(StoreEmployeeRequest::class);
        $validated = $request->validated();

        $school = app(SchoolContext::class)->get()
            ?? School::findOrFail($validated['school_id'] ?? null);

        $employee = DB::transaction(function () use ($validated, $school) {
            $data = $validated;
            $data['school_id'] = $school->id;
            $data['employee_number'] = app(NumberGenerator::class)->next(
                Employee::class,
                'employee_number',
                $school,
                'EMP'
            );

            $employee = Employee::create($data);
            AuditLogger::log('employee.created', $employee);

            return $employee;
        });

        return new EmployeeResource($employee->load($this->with()));
    }
}