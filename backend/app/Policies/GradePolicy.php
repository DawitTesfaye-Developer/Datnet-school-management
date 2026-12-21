<?php

namespace App\Policies;

use App\Models\Grade;
use App\Models\User;

class GradePolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('grade.enter') || $user->hasPermissionTo('grade.review'); }

    public function view(User $user, Grade $grade): bool
    {
        if ($user->hasRole('super_admin')) return true;
        return $user->school_id === $grade->examSubject?->exam?->school_id
            && ($user->hasPermissionTo('grade.enter') || $user->hasPermissionTo('grade.review'));
    }

    public function enter(User $user, Grade $grade): bool
    {
        return $user->hasPermissionTo('grade.enter')
            && ($user->hasRole('super_admin') || $user->school_id === $grade->examSubject?->exam?->school_id)
            && ! $grade->isSubmitted();
    }

    public function submit(User $user, Grade $grade): bool
    {
        return $user->hasPermissionTo('grade.enter')
            && ($user->hasRole('super_admin') || $user->school_id === $grade->examSubject?->exam?->school_id)
            && ! $grade->isSubmitted();
    }

    public function review(User $user, Grade $grade): bool
    {
        return $user->hasPermissionTo('grade.review')
            && ($user->hasRole('super_admin') || $user->school_id === $grade->examSubject?->exam?->school_id);
    }

    public function correct(User $user, Grade $grade): bool
    {
        return $user->hasPermissionTo('grade.correct')
            && ($user->hasRole('super_admin') || $user->school_id === $grade->examSubject?->exam?->school_id);
    }
}