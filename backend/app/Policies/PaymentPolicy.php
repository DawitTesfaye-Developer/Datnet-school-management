<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('invoice.view') || $user->hasPermissionTo('finance.report');
    }

    public function view(User $user, Payment $payment): bool
    {
        return ($user->hasPermissionTo('invoice.view') || $user->hasPermissionTo('finance.report'))
            && ($user->hasRole('super_admin') || $user->school_id === $payment->school_id);
    }

    public function record(User $user): bool { return $user->hasPermissionTo('payment.record'); }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->hasPermissionTo('payment.verify')
            && ($user->hasRole('super_admin') || $user->school_id === $payment->school_id)
            && $payment->isPending();
    }

    public function reverse(User $user, Payment $payment): bool
    {
        return $user->hasPermissionTo('payment.reverse')
            && ($user->hasRole('super_admin') || $user->school_id === $payment->school_id)
            && $payment->isVerified();
    }
}
