<?php

namespace App\Policies;

use App\Models\Payslip;
use App\Models\User;

class PayslipPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('payroll.view'); }

    public function view(User $user, Payslip $slip): bool
    {
        return $user->hasPermissionTo('payroll.view')
            && ($user->hasRole('super_admin') || $user->school_id === $slip->school_id);
    }

    public function pay(User $user, Payslip $slip): bool
    {
        return $user->hasPermissionTo('payroll.process')
            && ($user->hasRole('super_admin') || $user->school_id === $slip->school_id)
            && !$slip->isPaid()
            && !$slip->payrollPeriod?->isClosed();
    }

    public function delete(User $user, Payslip $slip): bool
    {
        return $user->hasPermissionTo('payroll.process')
            && ($user->hasRole('super_admin') || $user->school_id === $slip->school_id)
            && $slip->isGenerated()
            && !$slip->payrollPeriod?->isClosed();
    }
}
