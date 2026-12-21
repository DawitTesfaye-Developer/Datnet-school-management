<?php

namespace App\Policies;

use App\Models\Guardian;
use App\Models\User;

class GuardianPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('guardian.view'); }

    public function view(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo('guardian.view') && $this->sameSchool($user, $guardian);
    }

    public function create(User $user): bool { return $user->hasPermissionTo('guardian.manage'); }

    public function update(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo('guardian.manage') && $this->sameSchool($user, $guardian);
    }

    public function delete(User $user, Guardian $guardian): bool
    {
        return $user->hasPermissionTo('guardian.manage') && $this->sameSchool($user, $guardian);
    }

    protected function sameSchool(User $user, Guardian $guardian): bool
    {
        return $user->hasRole('super_admin') || $user->school_id === $guardian->school_id;
    }
}
