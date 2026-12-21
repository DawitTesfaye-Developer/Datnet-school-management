<?php

namespace App\Policies;

class TimetableSlotPolicy extends SchoolOwnedPolicy
{
    protected function module(): string { return 'academic_year'; }
}
