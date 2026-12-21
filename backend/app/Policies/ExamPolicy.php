<?php

namespace App\Policies;

use App\Models\Exam;
use App\Models\User;

class ExamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('exam.view');
    }

    public function view(User $user, Exam $exam): bool
    {
        return $user->hasPermissionTo('exam.view') && $this->sameSchool($user, $exam);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('exam.manage');
    }

    public function update(User $user, Exam $exam): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $exam)
            && ! $exam->isPublished();
    }

    public function delete(User $user, Exam $exam): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $exam)
            && $exam->isDraft();
    }

    public function publish(User $user, Exam $exam): bool
    {
        return $user->hasPermissionTo('grade.publish')
            && $this->sameSchool($user, $exam)
            && $exam->isActive();
    }

    public function activate(User $user, Exam $exam): bool
    {
        return $user->hasPermissionTo('exam.manage')
            && $this->sameSchool($user, $exam)
            && $exam->isDraft();
    }

    public function review(User $user, Exam $exam): bool
    {
        return $user->hasPermissionTo('grade.review')
            && $this->sameSchool($user, $exam);
    }

    protected function sameSchool(User $user, Exam $exam): bool
    {
        return $user->hasRole('super_admin') || $user->school_id === $exam->school_id;
    }
}