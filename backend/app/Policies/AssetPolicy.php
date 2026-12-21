<?php

namespace App\Policies;

class AssetPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'inventory'; }
}
