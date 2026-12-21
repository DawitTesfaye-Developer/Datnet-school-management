<?php

namespace App\Policies;

class GradeLevelPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'grade_level'; }
}
