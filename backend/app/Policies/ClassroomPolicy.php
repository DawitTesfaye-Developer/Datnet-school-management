<?php

namespace App\Policies;

class ClassroomPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'academic_year'; }
}
