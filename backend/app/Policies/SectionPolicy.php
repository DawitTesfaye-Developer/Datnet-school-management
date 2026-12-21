<?php

namespace App\Policies;

class SectionPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'section'; }
}
