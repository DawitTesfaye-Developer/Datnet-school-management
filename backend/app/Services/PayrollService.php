<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\Payslip;
use DomainException;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function __construct(private NumberGenerator $numbers) {}

    /**
     * Generate payslips for every active employee with an active contract.
     * Idempotent: employees that already have a payslip for this period are skipped.
     */
    public function generatePayslips(PayrollPeriod $period): int
    {
        if (!$period->isDraft()) {
            throw new DomainException('Payslips can only be generated for draft periods.');
        }

        $school = $period->school;

        $employees = Employee::where('school_id', $school->id)
            ->where('status', 'active')
            ->with(['activeContract', 'department', 'salaryStructure.components'])
            ->get();

        $count = 0;
        DB::transaction(function () use ($employees, $period, $school, &$count) {
            foreach ($employees as $employee) {
                if (!$employee->activeContract) continue;

                if (Payslip::where('employee_id', $employee->id)
                    ->where('payroll_period_id', $period->id)
                    ->exists()) {
                    continue;
                }

                $basic = (float) $employee->activeContract->salary;
                $currency = $employee->activeContract->currency ?? 'ETB';
                $allowances = 0.0;
                $deductions = 0.0;
                $items = [];

                if ($employee->salaryStructure) {
                    foreach ($employee->salaryStructure->components as $comp) {
                        $amount = $comp->amount_type === 'percentage'
                            ? round($basic * ((float) $comp->amount) / 100, 2)
                            : round((float) $comp->amount, 2);

                        if ($comp->type === 'allowance') {
                            $allowances += $amount;
                        } else {
                            $deductions += $amount;
                        }
                        $items[] = [
                            'name' => $comp->name,
                            'type' => $comp->type,
                            'amount' => $amount,
                        ];
                    }
                }

                $gross = round($basic + $allowances, 2);
                $net = round($gross - $deductions, 2);

                $payslip = Payslip::create([
                    'school_id' => $school->id,
                    'employee_id' => $employee->id,
                    'payroll_period_id' => $period->id,
                    'payslip_number' => $this->numbers->next(Payslip::class, 'payslip_number', $school, 'PSL'),
                    'position' => $employee->position,
                    'department_name' => $employee->department?->name,
                    'basic_salary' => $basic,
                    'total_allowances' => round($allowances, 2),
                    'total_deductions' => round($deductions, 2),
                    'gross_pay' => $gross,
                    'net_pay' => $net,
                    'currency' => $currency,
                    'status' => 'generated',
                ]);

                foreach ($items as $item) {
                    $payslip->items()->create($item);
                }
                $count++;
            }

            $period->update([
                'status' => 'active',
                'generated_by' => auth()->id(),
                'generated_at' => now(),
            ]);
        });

        AuditLogger::log('payroll.generated', $period, ['count' => $count]);

        return $count;
    }

    public function payPayslip(Payslip $payslip, string $method, ?string $notes = null): Payslip
    {
        if ($payslip->isPaid()) {
            throw new DomainException('Payslip is already paid.');
        }
        if ($payslip->payrollPeriod && $payslip->payrollPeriod->isClosed()) {
            throw new DomainException('Cannot pay a payslip in a closed period.');
        }

        $payslip->update([
            'status' => 'paid',
            'paid_at' => now(),
            'paid_by' => auth()->id(),
            'payment_method' => $method,
            'notes' => $notes ?? $payslip->notes,
        ]);

        AuditLogger::log('payslip.paid', $payslip, ['method' => $method]);

        return $payslip->fresh(['employee', 'items']);
    }

    public function closePeriod(PayrollPeriod $period): PayrollPeriod
    {
        if (!$period->isActive()) {
            throw new DomainException('Only active periods can be closed.');
        }

        $unpaid = $period->payslips()->where('status', '!=', 'paid')->count();
        if ($unpaid > 0) {
            throw new DomainException("Cannot close period — {$unpaid} payslip(s) still unpaid.");
        }

        $period->update([
            'status' => 'closed',
            'closed_by' => auth()->id(),
            'closed_at' => now(),
        ]);

        AuditLogger::log('payroll.closed', $period);

        return $period->fresh();
    }

    /** Summary stats for a period. */
    public function periodSummary(PayrollPeriod $period): array
    {
        $slips = $period->payslips()->get();
        return [
            'payslip_count' => $slips->count(),
            'paid_count' => $slips->where('status', 'paid')->count(),
            'total_basic' => round((float) $slips->sum('basic_salary'), 2),
            'total_allowances' => round((float) $slips->sum('total_allowances'), 2),
            'total_deductions' => round((float) $slips->sum('total_deductions'), 2),
            'total_gross' => round((float) $slips->sum('gross_pay'), 2),
            'total_net' => round((float) $slips->sum('net_pay'), 2),
        ];
    }
}
