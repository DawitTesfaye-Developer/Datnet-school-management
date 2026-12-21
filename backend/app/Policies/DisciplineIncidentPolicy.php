<?php

namespace App\Policies;

class DisciplineIncidentPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'discipline'; }
}
