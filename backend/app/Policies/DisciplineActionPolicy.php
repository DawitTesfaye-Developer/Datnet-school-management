<?php

namespace App\Policies;

class DisciplineActionPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'discipline'; }
}
