<?php

namespace App\Policies;

class FeeStructurePolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'fee_structure'; }
}
