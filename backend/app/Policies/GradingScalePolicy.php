<?php

namespace App\Policies;

class GradingScalePolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'exam'; }
}