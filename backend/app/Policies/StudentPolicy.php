<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('student.view');
    }

    public function view(User $user, Student $student): bool
    {
        return $user->hasPermissionTo('student.view') && $this->sameSchool($user, $student);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('student.create');
    }

    public function update(User $user, Student $student): bool
    {
        return $user->hasPermissionTo('student.update') && $this->sameSchool($user, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->hasPermissionTo('student.delete') && $this->sameSchool($user, $student);
    }

    protected function sameSchool(User $user, Student $student): bool
    {
        return $user->hasRole('super_admin') || $user->school_id === $student->school_id;
    }
}