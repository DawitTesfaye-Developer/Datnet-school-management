<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // filtering happens in query
    }

    public function view(User $user, Announcement $a): bool
    {
        if ($user->hasRole('super_admin')) return true;
        return $a->isVisibleTo($user) || $user->hasPermissionTo('announcement.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('announcement.manage');
    }

    public function update(User $user, Announcement $a): bool
    {
        return $user->hasPermissionTo('announcement.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $a->school_id);
    }

    public function delete(User $user, Announcement $a): bool
    {
        return $user->hasPermissionTo('announcement.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $a->school_id);
    }
}
