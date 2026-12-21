<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class SchoolOwnedPolicy
{
    abstract protected function module(): string;

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo($this->module().'.view');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->hasPermissionTo($this->module().'.view')
            && $this->sameSchool($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo($this->module().'.manage');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->hasPermissionTo($this->module().'.manage')
            && $this->sameSchool($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->hasPermissionTo($this->module().'.manage')
            && $this->sameSchool($user, $model);
    }

    protected function sameSchool(User $user, Model $model): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->school_id === $model->getAttribute('school_id');
    }
}
