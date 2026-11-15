<?php

namespace App\Filament\Admin\Resources\Roles;

use App\Enums\SystemRole;
use App\Filament\Admin\Resources\Roles\Pages\CreateRole;
use App\Filament\Admin\Resources\Roles\Pages\EditRole;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\Pages\ViewRole;
use App\Models\User;
use App\Support\Access\AccessGuard;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Shield's role editor with this base's hierarchy rules on top:
 * the Super Admin role is hidden from everyone but Super Admins, and the
 * permission checkboxes only offer what the signed-in account holds itself.
 */
class RoleResource extends ShieldRoleResource
{
    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = auth()->user();

        return parent::getEloquentQuery()
            ->when(
                ! ($actor instanceof User && $actor->isSuperAdmin()),
                fn (Builder $query) => $query->where('name', '!=', SystemRole::SuperAdmin->value),
            );
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<string, int|null>|int|string|null  $columns
     * @param  array<string, int|null>|int|string|null  $columnSpan
     */
    public static function getCheckboxListFormComponent(string $name, array $options, bool $searchable = true, array|int|string|null $columns = null, array|int|string|null $columnSpan = null): Component
    {
        $actor = auth()->user();

        return parent::getCheckboxListFormComponent(
            $name,
            app(AccessGuard::class)->grantableOptions($actor instanceof User ? $actor : null, $options),
            $searchable,
            $columns,
            $columnSpan,
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
