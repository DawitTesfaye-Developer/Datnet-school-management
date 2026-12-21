<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('invoice.view') || $user->hasPermissionTo('finance.report');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return ($user->hasPermissionTo('invoice.view') || $user->hasPermissionTo('finance.report'))
            && ($user->hasRole('super_admin') || $user->school_id === $invoice->school_id);
    }

    public function create(User $user): bool { return $user->hasPermissionTo('invoice.manage'); }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo('invoice.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $invoice->school_id)
            && !$invoice->isVoid() && !$invoice->isPaid();
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo('invoice.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $invoice->school_id)
            && !$invoice->isVoid();
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->hasPermissionTo('invoice.manage')
            && ($user->hasRole('super_admin') || $user->school_id === $invoice->school_id)
            && $invoice->payments()->count() === 0;
    }
}
