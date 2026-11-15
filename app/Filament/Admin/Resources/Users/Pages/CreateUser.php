<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Access\AccessGuard;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /** @var list<string> */
    protected array $requestedRoles = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->requestedRoles = array_values((array) ($data['roles'] ?? []));
        unset($data['roles']);

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var User $actor */
        $actor = auth()->user();

        /** @var User $user */
        $user = $this->getRecord();

        // An account created by an administrator is vouched for by them.
        $user->forceFill(['email_verified_at' => now()])->save();

        $user->syncRoles(app(AccessGuard::class)->rolesToSync($actor, $user, $this->requestedRoles));
    }
}
