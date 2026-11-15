<?php

namespace App\Filament\Admin\Resources\Roles\Pages;

use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Models\User;
use App\Support\Access\AccessGuard;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole as ShieldCreateRole;

class CreateRole extends ShieldCreateRole
{
    protected static string $resource = RoleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = parent::mutateFormDataBeforeCreate($data);

        /** @var User $actor */
        $actor = auth()->user();

        // Never trust the submitted list: keep only what this account may grant.
        $this->permissions = collect(
            app(AccessGuard::class)->permissionsToSync($actor, null, $this->permissions),
        );

        return $data;
    }
}
