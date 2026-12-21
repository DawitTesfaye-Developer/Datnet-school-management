<?php

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;

class EnrollmentPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('student.view'); }
    public function view(User $user, Enrollment $e): bool {
        return $user->hasPermissionTo('student.view')
            && ($user->hasRole('super_admin') || $user->school_id === $e->school_id);
    }
    public function update(User $user, Enrollment $e): bool {
        return $user->hasPermissionTo('student.enroll')
            && ($user->hasRole('super_admin') || $user->school_id === $e->school_id);
    }
}