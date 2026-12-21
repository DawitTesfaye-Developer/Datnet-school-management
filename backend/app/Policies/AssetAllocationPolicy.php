<?php

namespace App\Policies;

class AssetAllocationPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'inventory'; }
}
