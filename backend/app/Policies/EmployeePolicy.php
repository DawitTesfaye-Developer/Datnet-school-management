<?php

namespace App\Policies;

class EmployeePolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'employee'; }
}