<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\Student;
use App\Models\User;

class AssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('assignment.view');
    }

    public function view(User $user, Assignment $assignment): bool
    {
        if (!$user->hasPermissionTo('assignment.view')) return false;
        if ($user->hasRole('super_admin')) return true;
        if ($user->school_id !== $assignment->school_id) return false;

        if ($user->hasRole('student')) {
            if (!$assignment->isPublished()) return false;
            $student = Student::where('user_id', $user->id)->first();
            if (!$student) return false;
            return $student->enrollments()
                ->where('section_id', $assignment->section_id)
                ->where('academic_year_id', $assignment->academic_year_id)
                ->where('status', 'active')
                ->exists();
        }

        return true;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('assignment.manage');
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $user->hasPermissionTo('assignment.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $assignment->school_id)
            && !$assignment->isClosed();
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $user->hasPermissionTo('assignment.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $assignment->school_id)
            && $assignment->isDraft();
    }

    public function publish(User $user, Assignment $assignment): bool
    {
        return $user->hasPermissionTo('assignment.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $assignment->school_id)
            && $assignment->isDraft();
    }

    public function close(User $user, Assignment $assignment): bool
    {
        return $user->hasPermissionTo('assignment.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $assignment->school_id)
            && $assignment->isPublished();
    }
}
