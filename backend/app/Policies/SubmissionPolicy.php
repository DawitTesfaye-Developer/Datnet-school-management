<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('assignment.view')
            || $user->hasPermissionTo('submission.grade');
    }

    public function view(User $user, Submission $submission): bool
    {
        if ($user->hasRole('super_admin')) return true;

        $assignment = $submission->assignment;
        if (!$assignment || $user->school_id !== $assignment->school_id) return false;

        if ($user->hasPermissionTo('submission.grade')) return true;

        return $submission->student && $submission->student->user_id === $user->id;
    }

    public function grade(User $user, Submission $submission): bool
    {
        $assignment = $submission->assignment;
        return $user->hasPermissionTo('submission.grade')
            && ($user->hasRole('super_admin') || ($assignment && $user->school_id === $assignment->school_id));
    }
}
