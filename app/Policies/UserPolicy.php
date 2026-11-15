<?php

namespace App\Policies;

use App\Models\User;

/**
 * Super Admin never reaches this class (Gate::before answers first), so every
 * rule here is about what a non-developer account may do. Super Admin
 * accounts do not exist as far as everyone else is concerned.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('ViewAny:User');
    }

    public function view(User $actor, User $user): bool
    {
        return ! $user->isSuperAdmin() && $actor->can('View:User');
    }

    public function create(User $actor): bool
    {
        return $actor->can('Create:User');
    }

    public function update(User $actor, User $user): bool
    {
        return ! $user->isSuperAdmin() && $actor->can('Update:User');
    }

    public function delete(User $actor, User $user): bool
    {
        return ! $user->isSuperAdmin() && $actor->isNot($user) && $actor->can('Delete:User');
    }

    public function deleteAny(User $actor): bool
    {
        return $actor->can('DeleteAny:User');
    }

    /** Suspend or reactivate an account. */
    public function suspend(User $actor, User $user): bool
    {
        return ! $user->isSuperAdmin() && $actor->isNot($user) && $actor->can('Update:User');
    }
}
