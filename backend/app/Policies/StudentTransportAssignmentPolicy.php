<?php

namespace App\Policies;

class StudentTransportAssignmentPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'transport'; }
}
