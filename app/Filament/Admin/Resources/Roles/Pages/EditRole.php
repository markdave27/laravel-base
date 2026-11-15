<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\AccessGuard;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;

class EditRole extends ShieldEditRole
{
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        /** @var User $actor */
        $actor = auth()->user();

        /** @var Role $role */
        $role = $this->getRecord();

        // Never trust the submitted list: grant only what this account holds,
        // and leave permissions above its own access exactly as they were.
        $this->permissions = collect(
            app(AccessGuard::class)->permissionsToSync($actor, $role, $this->permissions),
        );

        if ($role->isSystemRole()) {
            $data['name'] = $role->name;
            $data['guard_name'] = $role->guard_name;
        }

        return $data;
    }
}
