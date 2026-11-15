<?php

namespace App\Policies;

use App\Enums\SystemRole;
use App\Models\Role;
use App\Models\User;

/**
 * Super Admin never reaches this class (Gate::before answers first).
 *
 * For everyone else: the Super Admin role is invisible, and the Admin role is
 * read-only because its permission set is decided by the developer.
 */
class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('ViewAny:Role');
    }

    public function view(User $actor, Role $role): bool
    {
        return ! $role->isSuperAdmin() && $actor->can('View:Role');
    }

    public function create(User $actor): bool
    {
        return $actor->can('Create:Role');
    }

    public function update(User $actor, Role $role): bool
    {
        return ! in_array($role->name, [SystemRole::SuperAdmin->value, SystemRole::Admin->value], true)
            && $actor->can('Update:Role');
    }

    public function delete(User $actor, Role $role): bool
    {
        return ! $role->isSystemRole() && $actor->can('Delete:Role');
    }

    public function deleteAny(User $actor): bool
    {
        return $actor->can('DeleteAny:Role');
    }
}
