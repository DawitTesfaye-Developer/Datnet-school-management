<?php

namespace App\Policies;

class TeacherSubjectAssignmentPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'academic_year'; }
}
