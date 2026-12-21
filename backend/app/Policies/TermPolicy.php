<?php

namespace App\Policies;

class TermPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'term'; }
}
