<?php

namespace App\Policies;

use App\Models\ReportCard;
use App\Models\User;

class ReportCardPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('exam.view');
    }

    public function view(User $user, ReportCard $card): bool
    {
        return $user->hasPermissionTo('exam.view') && $this->sameSchool($user, $card);
    }

    public function generate(User $user): bool
    {
        return $user->hasPermissionTo('exam.manage');
    }

    public function publish(User $user, ReportCard $card): bool
    {
        return $user->hasPermissionTo('grade.publish') && $this->sameSchool($user, $card);
    }

    public function update(User $user, ReportCard $card): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $card)
            && ! $card->isPublished();
    }

    public function delete(User $user, ReportCard $card): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $card)
            && ! $card->isPublished();
    }

    protected function sameSchool(User $user, ReportCard $card): bool
    {
        return $user->hasRole('super_admin') || $user->school_id === $card->school_id;
    }
}
