<?php

use App\Enums\SystemRole;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Access\AccessGuard;
use Livewire\Livewire;

beforeEach(function () {
    $this->super = userWithRole(SystemRole::SuperAdmin);
    $this->admin = userWithRole(SystemRole::Admin);
    $this->staff = userWithRole(SystemRole::User);

    $this->role = fn (SystemRole $role): Role => Role::findByName($role->value, 'web');
});

it('seeds the Admin role with the Admin panel permissions and the User role with none', function () {
    expect(($this->role)(SystemRole::Admin)->permissions->pluck('name')->all())
        ->toContain('ViewAny:User', 'Create:User', 'Update:User', 'Delete:User', 'ViewAny:Role', 'Create:Role')
        ->and(($this->role)(SystemRole::User)->permissions)->toHaveCount(0);
});

it('hides the Super Admin role from an Admin', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListRoles::class)
        ->assertCanSeeTableRecords([($this->role)(SystemRole::Admin), ($this->role)(SystemRole::User)])
        ->assertCanNotSeeTableRecords([($this->role)(SystemRole::SuperAdmin)]);

    $this->get(RoleResource::getUrl('edit', ['record' => ($this->role)(SystemRole::SuperAdmin)]))->assertNotFound();
});

it('makes the Admin role read-only for an Admin but editable for a Super Admin', function () {
    $adminRole = ($this->role)(SystemRole::Admin);

    $this->actingAs($this->admin)
        ->get(RoleResource::getUrl('edit', ['record' => $adminRole]))->assertForbidden();

    $this->get(RoleResource::getUrl('edit', ['record' => ($this->role)(SystemRole::User)]))->assertOk();

    $this->actingAs($this->super)
        ->get(RoleResource::getUrl('edit', ['record' => $adminRole]))->assertOk();
});

it('identifies roles by uuid in the url and never by numeric id', function () {
    $role = ($this->role)(SystemRole::User);

    $this->actingAs($this->admin);

    expect(RoleResource::getUrl('edit', ['record' => $role]))->toContain($role->uuid);

    $this->get("/admin/roles/{$role->id}/edit")->assertNotFound();
});

it('does not let an Admin grant or strip a permission they do not hold', function () {
    $secret = Permission::findOrCreate('View:PayrollReport', 'web');
    $custom = Role::findOrCreate('auditor', 'web');
    $custom->givePermissionTo($secret);

    $guard = app(AccessGuard::class);

    // Asking for a permission above their access: silently dropped.
    expect($guard->permissionsToSync($this->admin, null, ['ViewAny:User', 'View:SomethingElse']))
        ->toBe(['ViewAny:User']);

    // Saving a role that already holds one: it is neither granted nor removed.
    expect($guard->permissionsToSync($this->admin, $custom, ['ViewAny:User']))
        ->toEqualCanonicalizing(['ViewAny:User', 'View:PayrollReport']);

    // A Super Admin decides freely.
    expect($guard->permissionsToSync($this->super, $custom, ['ViewAny:User']))
        ->toBe(['ViewAny:User']);

    expect($guard->grantableOptions($this->admin, ['ViewAny:User' => 'x', 'View:PayrollReport' => 'y']))
        ->toBe(['ViewAny:User' => 'x']);
});

it('protects the starting roles from being renamed or deleted', function () {
    $userRole = ($this->role)(SystemRole::User);

    expect(fn () => $userRole->delete())->toThrow(LogicException::class)
        ->and(fn () => $userRole->update(['name' => 'member']))->toThrow(LogicException::class)
        ->and($this->admin->can('delete', $userRole))->toBeFalse()
        ->and($this->admin->can('delete', ($this->role)(SystemRole::User)))->toBeFalse()
        ->and(($this->role)(SystemRole::User)->name)->toBe(SystemRole::User->value)
        ->and($this->admin->can('delete', Role::findOrCreate('auditor', 'web')))->toBeTrue();
});

it('gives a custom role exactly the access it was granted', function () {
    $auditor = Role::findOrCreate('auditor', 'web');
    $auditor->syncPermissions(['ViewAny:User', 'View:User']);

    $person = User::factory()->create();
    $person->assignRole($auditor);

    $this->actingAs($person);

    $this->get(UserResource::getUrl('index'))->assertOk();
    $this->get(UserResource::getUrl('view', ['record' => $this->staff]))->assertOk();
    $this->get(UserResource::getUrl('create'))->assertForbidden();
    $this->get(UserResource::getUrl('edit', ['record' => $this->staff]))->assertForbidden();
    $this->get(RoleResource::getUrl('index'))->assertForbidden();
    $this->get('/system')->assertForbidden();
});
