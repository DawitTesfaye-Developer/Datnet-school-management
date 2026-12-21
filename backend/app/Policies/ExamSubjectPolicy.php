<?php

namespace App\Policies;

use App\Models\ExamSubject;
use App\Models\User;

class ExamSubjectPolicy
{
    public function viewAny(User $user): bool { return $user->hasPermissionTo('exam.view'); }
    public function view(User $user, ExamSubject $s): bool
    {
        return $user->hasPermissionTo('exam.view') && $this->sameSchool($user, $s);
    }
    public function create(User $user): bool { return $user->hasPermissionTo('exam.manage'); }
    public function update(User $user, ExamSubject $s): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $s)
            && ! $s->exam?->isPublished();
    }
    public function delete(User $user, ExamSubject $s): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $s)
            && ! $s->exam?->isPublished();
    }

    protected function sameSchool(User $user, ExamSubject $s): bool
    {
        if ($user->hasRole('super_admin')) return true;
        return $user->school_id === $s->exam?->school_id;
    }
}