<?php

namespace App\Policies;

use App\Models\SalaryStructure;
use App\Models\User;

class SalaryStructurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('payroll.view') || $user->hasPermissionTo('employee.view');
    }

    public function view(User $user, SalaryStructure $s): bool
    {
        return $this->viewAny($user)
            && ($user->hasRole('super_admin') || $user->school_id === $s->school_id);
    }

    public function create(User $user): bool { return $user->hasPermissionTo('employee.manage'); }

    public function update(User $user, SalaryStructure $s): bool
    {
        return $user->hasPermissionTo('employee.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $s->school_id);
    }

    public function delete(User $user, SalaryStructure $s): bool
    {
        return $user->hasPermissionTo('employee.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $s->school_id)
            && $s->employees()->count() === 0;
    }
}
