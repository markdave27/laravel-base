<?php

namespace App\Models;

use App\Enums\SystemRole;
use App\Models\Concerns\HasPublicUuid;
use LogicException;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property string $uuid
 * @property string $name
 * @property string $guard_name
 */
class Role extends SpatieRole
{
    use HasPublicUuid;

    protected static function booted(): void
    {
        // Last line of defence, whatever screen or script makes the change.
        static::updating(function (Role $role): void {
            if ($role->isDirty('name') && in_array($role->getOriginal('name'), SystemRole::values(), true)) {
                throw new LogicException('The starting roles cannot be renamed.');
            }
        });

        static::deleting(function (Role $role): void {
            if ($role->isSystemRole()) {
                throw new LogicException('The starting roles cannot be deleted.');
            }
        });
    }

    /** One of the three starting roles; these can never be renamed or deleted. */
    public function isSystemRole(): bool
    {
        return in_array($this->storedName(), SystemRole::values(), true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->storedName() === SystemRole::SuperAdmin->value;
    }

    /** The name as saved, so an unsaved rename cannot dodge the checks above. */
    private function storedName(): string
    {
        return $this->exists ? (string) $this->getOriginal('name') : (string) $this->name;
    }
}
