<?php

namespace App\Policies;

use App\Models\AttendanceSession;
use App\Models\User;

class AttendanceSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('attendance.view');
    }

    public function view(User $user, AttendanceSession $session): bool
    {
        return $user->hasPermissionTo('attendance.view')
            && $this->sameSchool($user, $session);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('attendance.take');
    }

    public function update(User $user, AttendanceSession $session): bool
    {
        return $user->hasPermissionTo('attendance.take')
            && $this->sameSchool($user, $session);
    }

    public function submit(User $user, AttendanceSession $session): bool
    {
        return $user->hasPermissionTo('attendance.take')
            && $this->sameSchool($user, $session)
            && $session->isDraft();
    }

    public function approve(User $user, AttendanceSession $session): bool
    {
        return $user->hasPermissionTo('attendance.approve')
            && $this->sameSchool($user, $session)
            && $session->isSubmitted();
    }

    public function returnToDraft(User $user, AttendanceSession $session): bool
    {
        return $user->hasPermissionTo('attendance.approve')
            && $this->sameSchool($user, $session)
            && $session->isSubmitted();
    }

    public function delete(User $user, AttendanceSession $session): bool
    {
        return $user->hasPermissionTo('attendance.take')
            && $this->sameSchool($user, $session)
            && $session->isDraft();
    }

    protected function sameSchool(User $user, AttendanceSession $session): bool
    {
        return $user->hasRole('super_admin') || $user->school_id === $session->school_id;
    }
}