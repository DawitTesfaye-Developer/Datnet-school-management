<?php

namespace App\Policies;

class LibraryLoanPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'library'; }
}
