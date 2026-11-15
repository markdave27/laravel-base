<?php

use App\Enums\SystemRole;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Access\AccessGuard;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->super = userWithRole(SystemRole::SuperAdmin);
    $this->admin = userWithRole(SystemRole::Admin);
    $this->staff = userWithRole(SystemRole::User);
});

it('hides Super Admin accounts from an Admin', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$this->admin, $this->staff])
        ->assertCanNotSeeTableRecords([$this->super]);

    $this->get(UserResource::getUrl('edit', ['record' => $this->super]))->assertNotFound();
    $this->get(UserResource::getUrl('view', ['record' => $this->super]))->assertNotFound();
});

it('shows every account to a Super Admin', function () {
    $this->actingAs($this->super);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$this->super, $this->admin, $this->staff]);
});

it('keeps accounts without permission out of user management', function () {
    $this->actingAs($this->staff);

    $this->get(UserResource::getUrl('index'))->assertForbidden();
    $this->get(UserResource::getUrl('create'))->assertForbidden();
    $this->get(UserResource::getUrl('edit', ['record' => $this->admin]))->assertForbidden();
});

it('identifies users by uuid in the url and never by numeric id', function () {
    $this->actingAs($this->admin);

    $url = UserResource::getUrl('edit', ['record' => $this->staff]);

    expect($url)->toContain($this->staff->uuid);

    $this->get($url)->assertOk();
    $this->get("/admin/users/{$this->staff->id}/edit")->assertNotFound();
    $this->get("/admin/users/{$this->staff->id}")->assertNotFound();
});

it('lets an Admin create a user with a role', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'a-strong-password',
            'roles' => [SystemRole::User->value],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $created = User::where('email', 'new@example.com')->sole();

    expect($created->getRoleNames()->all())->toBe([SystemRole::User->value])
        ->and($created->email_verified_at)->not->toBeNull()
        ->and($created->password)->not->toBe('a-strong-password');
});

it('does not let an Admin hand out the Super Admin role', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'a-strong-password',
            'roles' => [SystemRole::SuperAdmin->value],
        ])
        ->call('create')
        ->assertHasFormErrors(['roles']);

    expect(User::where('email', 'sneaky@example.com')->exists())->toBeFalse();

    $guard = app(AccessGuard::class);

    expect($guard->assignableRoleNames($this->admin)->all())->not->toContain(SystemRole::SuperAdmin->value)
        ->and($guard->rolesToSync($this->admin, $this->staff, [SystemRole::SuperAdmin->value, SystemRole::User->value]))
        ->toBe([SystemRole::User->value])
        ->and($guard->assignableRoleNames($this->super)->all())->toContain(SystemRole::SuperAdmin->value);
});

it('keeps the current password when the field is left empty', function () {
    $this->actingAs($this->admin);
    $hash = $this->staff->password;

    Livewire::test(EditUser::class, ['record' => $this->staff->uuid])
        ->fillForm(['name' => 'Renamed', 'password' => null])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->staff->refresh()->name)->toBe('Renamed')
        ->and($this->staff->password)->toBe($hash)
        ->and($this->staff->getRoleNames()->all())->toBe([SystemRole::User->value]);
});

it('never lets the last Super Admin be deleted or demoted', function () {
    expect(fn () => $this->super->delete())->toThrow(LogicException::class);

    expect(fn () => app(AccessGuard::class)->rolesToSync($this->super, $this->super, [SystemRole::Admin->value]))
        ->toThrow(ValidationException::class);

    $this->actingAs($this->super);

    Livewire::test(EditUser::class, ['record' => $this->super->uuid])
        ->fillForm(['roles' => [SystemRole::Admin->value]])
        ->call('save')
        ->assertHasFormErrors(['roles']);

    expect($this->super->refresh()->isSuperAdmin())->toBeTrue();

    // With a second Super Admin in place the first one can step down.
    userWithRole(SystemRole::SuperAdmin);

    Livewire::test(EditUser::class, ['record' => $this->super->uuid])
        ->fillForm(['roles' => [SystemRole::Admin->value]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->super->refresh()->isSuperAdmin())->toBeFalse();
});

it('lets an Admin suspend a user, which locks the account out of every panel', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListUsers::class)
        ->callTableAction('suspend', $this->staff)
        ->assertHasNoTableActionErrors();

    expect($this->staff->refresh()->isSuspended())->toBeTrue();

    $this->actingAs($this->staff)->get('/admin')->assertForbidden();

    $this->actingAs($this->admin);

    Livewire::test(ListUsers::class)->callTableAction('reactivate', $this->staff);

    expect($this->staff->refresh()->isSuspended())->toBeFalse();
});

it('does not let an account suspend or delete itself', function () {
    expect($this->admin->can('suspend', $this->admin))->toBeFalse()
        ->and($this->admin->can('delete', $this->admin))->toBeFalse()
        ->and($this->admin->can('suspend', $this->staff))->toBeTrue()
        ->and($this->admin->can('update', $this->super))->toBeFalse()
        ->and($this->admin->can('delete', $this->super))->toBeFalse();
});
