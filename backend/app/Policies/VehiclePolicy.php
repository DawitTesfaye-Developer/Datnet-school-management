<?php

namespace App\Policies;

class VehiclePolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'transport'; }
}
