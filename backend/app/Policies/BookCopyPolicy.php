<?php

namespace App\Policies;

class BookCopyPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'library'; }
}
