<?php

namespace App\Policies;

use App\Models\AttendanceCorrectionRequest;
use App\Models\User;

class AttendanceCorrectionRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('attendance.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('attendance.correct');
    }

    public function review(User $user, AttendanceCorrectionRequest $req): bool
    {
        return $user->hasPermissionTo('attendance.approve')
            && ($user->hasRole('super_admin') || $user->school_id === $req->school_id);
    }
}