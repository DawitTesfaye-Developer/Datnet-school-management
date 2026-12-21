<?php

namespace App\Policies;

use App\Models\EmploymentContract;
use App\Models\User;

class EmploymentContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('employee.view');
    }

    public function view(User $user, EmploymentContract $contract): bool
    {
        return $user->hasPermissionTo('employee.view')
            && $this->sameSchool($user, $contract);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('employee.manage');
    }

    public function update(User $user, EmploymentContract $contract): bool
    {
        return $user->hasPermissionTo('employee.manage')
            && $this->sameSchool($user, $contract);
    }

    public function delete(User $user, EmploymentContract $contract): bool
    {
        return $user->hasPermissionTo('employee.manage')
            && $this->sameSchool($user, $contract);
    }

    protected function sameSchool(User $user, EmploymentContract $contract): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->school_id === $contract->employee?->school_id;
    }
}