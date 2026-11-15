<?php

use App\Enums\SystemRole;

it('sends guests to the login page', function (string $panel) {
    $this->get("/{$panel}")->assertRedirect("/{$panel}/login");
})->with(['admin', 'system']);

it('lets a Super Admin into both panels', function () {
    $this->actingAs(userWithRole(SystemRole::SuperAdmin));

    $this->get('/system')->assertOk();
    $this->get('/admin')->assertOk();
});

it('keeps Admin and User out of the System panel', function (SystemRole $role) {
    $this->actingAs(userWithRole($role));

    $this->get('/system')->assertForbidden();
    $this->get('/admin')->assertOk();
})->with([SystemRole::Admin, SystemRole::User]);

it('lets only the Super Admin bypass permission checks', function () {
    expect(userWithRole(SystemRole::SuperAdmin)->can('anything-at-all'))->toBeTrue()
        ->and(userWithRole(SystemRole::Admin)->can('anything-at-all'))->toBeFalse()
        ->and(userWithRole(SystemRole::User)->can('anything-at-all'))->toBeFalse();
});
