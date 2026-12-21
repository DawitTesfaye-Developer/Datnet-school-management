<?php

namespace App\Policies;

use App\Models\Refund;
use App\Models\User;

class RefundPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('invoice.view');
    }

    public function view(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('invoice.view')
            && ($user->hasRole('super_admin') || $user->school_id === $refund->school_id);
    }

    public function request(User $user): bool { return $user->hasPermissionTo('payment.record'); }

    public function approve(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('payment.reverse')
            && ($user->hasRole('super_admin') || $user->school_id === $refund->school_id)
            && $refund->isPending();
    }

    public function complete(User $user, Refund $refund): bool
    {
        return $user->hasPermissionTo('payment.reverse')
            && ($user->hasRole('super_admin') || $user->school_id === $refund->school_id)
            && $refund->status === 'approved';
    }
}
