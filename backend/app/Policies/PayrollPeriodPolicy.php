<?php

namespace App\Policies;

use App\Models\PayrollPeriod;
use App\Models\User;

class PayrollPeriodPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('payroll.view'); }

    public function view(User $user, PayrollPeriod $p): bool
    {
        return $user->hasPermissionTo('payroll.view')
            && ($user->hasRole('super_admin') || $user->school_id === $p->school_id);
    }

    public function create(User $user): bool { return $user->hasPermissionTo('payroll.process'); }

    public function update(User $user, PayrollPeriod $p): bool
    {
        return $user->hasPermissionTo('payroll.process')
            && ($user->hasRole('super_admin') || $user->school_id === $p->school_id)
            && !$p->isClosed();
    }

    public function delete(User $user, PayrollPeriod $p): bool
    {
        return $user->hasPermissionTo('payroll.process')
            && ($user->hasRole('super_admin') || $user->school_id === $p->school_id)
            && $p->isDraft();
    }

    public function generate(User $user, PayrollPeriod $p): bool
    {
        return $user->hasPermissionTo('payroll.process')
            && ($user->hasRole('super_admin') || $user->school_id === $p->school_id);
    }

    public function close(User $user, PayrollPeriod $p): bool
    {
        return $user->hasPermissionTo('payroll.process')
            && ($user->hasRole('super_admin') || $user->school_id === $p->school_id)
            && $p->isActive();
    }
}
