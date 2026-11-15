<?php

namespace Database\Seeders;

use App\Enums\SystemRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the three starting roles and the permissions for every screen in
 * the Admin panel. Safe to run repeatedly; run it again after adding a module
 * so its permissions exist.
 *
 *  - Super Admin needs no permissions: it passes every check.
 *  - Admin starts with every Admin panel permission. A Super Admin can trim it.
 *  - User starts with none; access is granted per role from the UI.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Artisan::call('shield:generate', [
            '--all' => true,
            '--option' => 'permissions',
            '--panel' => 'admin',
            '--no-interaction' => true,
        ]);

        $existing = Role::query()->whereIn('name', SystemRole::values())->pluck('name');

        foreach (SystemRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        // Only on first creation, so a Super Admin's later trimming survives.
        if (! $existing->contains(SystemRole::Admin->value)) {
            Role::findByName(SystemRole::Admin->value, 'web')
                ->syncPermissions(Permission::query()->where('guard_name', 'web')->get());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
