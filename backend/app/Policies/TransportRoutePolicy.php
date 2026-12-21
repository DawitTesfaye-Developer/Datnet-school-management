<?php

namespace App\Policies;

class TransportRoutePolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'transport'; }
}
