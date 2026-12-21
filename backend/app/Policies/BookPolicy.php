<?php

namespace App\Policies;

class BookPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'library'; }
}
