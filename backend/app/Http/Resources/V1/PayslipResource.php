<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayslipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payslip_number' => $this->payslip_number,
            'position' => $this->position,
            'department_name' => $this->department_name,
            'basic_salary' => $this->basic_salary,
            'total_allowances' => $this->total_allowances,
            'total_deductions' => $this->total_deductions,
            'gross_pay' => $this->gross_pay,
            'net_pay' => $this->net_pay,
            'currency' => $this->currency,
            'status' => $this->status,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'payment_method' => $this->payment_method,
            'notes' => $this->notes,
            'employee' => $this->whenLoaded('employee', fn () => $this->employee ? [
                'id' => $this->employee->id,
                'employee_number' => $this->employee->employee_number,
                'full_name' => $this->employee->full_name,
            ] : null),
            'payroll_period' => new PayrollPeriodResource($this->whenLoaded('payrollPeriod')),
            'items' => PayslipItemResource::collection($this->whenLoaded('items')),
        ];
    }
}
