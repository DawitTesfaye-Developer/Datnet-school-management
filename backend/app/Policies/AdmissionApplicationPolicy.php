<?php

namespace App\Policies;

use App\Models\AdmissionApplication;
use App\Models\User;

class AdmissionApplicationPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('student.view'); }

    public function view(User $user, AdmissionApplication $app): bool
    {
        return $user->hasPermissionTo('student.view') && $this->sameSchool($user, $app);
    }

    public function create(User $user): bool { return $user->hasPermissionTo('student.create'); }

    public function update(User $user, AdmissionApplication $app): bool
    {
        return $user->hasPermissionTo('student.update') && $this->sameSchool($user, $app);
    }

    public function approve(User $user, AdmissionApplication $app): bool
    {
        return $user->hasPermissionTo('student.create') && $this->sameSchool($user, $app);
    }

    public function reject(User $user, AdmissionApplication $app): bool
    {
        return $user->hasPermissionTo('student.update') && $this->sameSchool($user, $app);
    }

    public function delete(User $user, AdmissionApplication $app): bool
    {
        return $user->hasPermissionTo('student.delete') && $this->sameSchool($user, $app);
    }

    protected function sameSchool(User $user, AdmissionApplication $app): bool
    {
        return $user->hasRole('super_admin') || $user->school_id === $app->school_id;
    }
}
