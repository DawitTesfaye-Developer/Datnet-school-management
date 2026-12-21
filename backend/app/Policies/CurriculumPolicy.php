<?php

namespace App\Policies;

class CurriculumPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'academic_year'; }
}
