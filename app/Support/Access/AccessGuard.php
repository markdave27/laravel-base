<?php

namespace App\Support\Access;

use App\Enums\SystemRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The rules that keep the role hierarchy intact, in one place so the UI, the
 * policies and the tests all rely on the same code:
 *
 *  - only a Super Admin may hand out the Super Admin role;
 *  - nobody can grant a permission they do not hold themselves;
 *  - the installation always keeps at least one Super Admin.
 */
class AccessGuard
{
    /**
     * Role names the actor is allowed to assign to a user.
     *
     * @return Collection<int, string>
     */
    public function assignableRoleNames(User $actor): Collection
    {
        /** @var Collection<int, string> $names */
        $names = Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($query) => $query->where('name', '!=', SystemRole::SuperAdmin->value))
            ->orderBy('name')
            ->pluck('name');

        return $names;
    }

    /**
     * The roles to store for $target when $actor submits $requested.
     * Roles the actor may not assign are left exactly as they were.
     *
     * @param  iterable<string>  $requested
     * @return list<string>
     */
    public function rolesToSync(User $actor, User $target, iterable $requested): array
    {
        $assignable = $this->assignableRoleNames($actor);
        $current = $target->exists ? $target->getRoleNames() : collect();

        $roles = collect($requested)->intersect($assignable)
            ->merge($current->diff($assignable))
            ->unique()
            ->values();

        if ($target->exists && $target->isSuperAdmin()
            && ! $roles->contains(SystemRole::SuperAdmin->value)
            && $this->isLastSuperAdmin($target)) {
            throw ValidationException::withMessages([
                'data.roles' => 'This is the only Super Admin. Give the role to another account first.',
            ]);
        }

        return $roles->all();
    }

    /**
     * The permissions to store on $role when $actor submits $requested.
     * Permissions the actor does not hold are left exactly as they were, so an
     * Admin can neither grant nor strip something above their own access.
     *
     * @param  iterable<string>  $requested
     * @return list<string>
     */
    public function permissionsToSync(User $actor, ?Role $role, iterable $requested): array
    {
        $requested = collect($requested)->unique()->values();

        if ($actor->isSuperAdmin()) {
            return $requested->all();
        }

        $held = $actor->getAllPermissions()->pluck('name');
        $current = $role?->exists ? $role->permissions()->pluck('name') : collect();

        return $requested->intersect($held)
            ->merge($current->diff($held))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Drop the permissions the actor cannot grant from a [name => label] list.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function grantableOptions(?User $actor, array $options): array
    {
        if ($actor === null) {
            return [];
        }

        if ($actor->isSuperAdmin()) {
            return $options;
        }

        $held = $actor->getAllPermissions()->pluck('name')->flip();

        return array_filter($options, fn (string $name): bool => $held->has($name), ARRAY_FILTER_USE_KEY);
    }

    public function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin()
            && User::role(SystemRole::SuperAdmin->value)->whereKeyNot($user->getKey())->doesntExist();
    }
}
