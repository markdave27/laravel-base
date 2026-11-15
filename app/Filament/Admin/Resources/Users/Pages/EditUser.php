<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Access\AccessGuard;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /** @var list<string> */
    protected array $requestedRoles = [];

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->hidden(fn (User $record): bool => app(AccessGuard::class)->isLastSuperAdmin($record)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $actor */
        $actor = auth()->user();

        /** @var User $user */
        $user = $this->getRecord();

        $data['roles'] = $user->getRoleNames()
            ->intersect(app(AccessGuard::class)->assignableRoleNames($actor))
            ->values()
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var User $actor */
        $actor = auth()->user();

        /** @var User $user */
        $user = $this->getRecord();

        // Resolved before anything is written, so a refused change (such as
        // demoting the only Super Admin) saves nothing at all.
        $this->requestedRoles = app(AccessGuard::class)->rolesToSync($actor, $user, (array) ($data['roles'] ?? []));
        unset($data['roles']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->getRecord();

        $user->syncRoles($this->requestedRoles);
    }
}
