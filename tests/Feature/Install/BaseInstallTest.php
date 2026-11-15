<?php

use App\Enums\SystemRole;
use App\Models\User;

it('installs in the chosen mode and creates the first accounts', function (string $mode) {
    $this->artisan('base:install', [
        '--mode' => $mode,
        '--name' => 'Acme',
        '--super-email' => 'dev@example.com',
        '--super-password' => 'secret-password',
        '--admin-email' => 'sysadmin@example.com',
        '--admin-password' => 'secret-password',
        '--no-env' => true,
        '--no-interaction' => true,
    ])->assertSuccessful();

    expect(config('base.mode'))->toBe($mode)
        ->and(User::where('email', 'dev@example.com')->sole()->isSuperAdmin())->toBeTrue()
        ->and(User::where('email', 'sysadmin@example.com')->sole()->hasRole(SystemRole::Admin->value))->toBeTrue()
        ->and(User::where('email', 'sysadmin@example.com')->sole()->isSuperAdmin())->toBeFalse();
})->with(['local', 'saas']);

it('rejects an unknown mode', function () {
    $this->artisan('base:install', ['--mode' => 'cloud', '--no-env' => true, '--no-interaction' => true])
        ->assertFailed();
});

it('requires a Super Admin when not interactive', function () {
    $this->artisan('base:install', ['--mode' => 'local', '--no-env' => true, '--no-interaction' => true])
        ->assertFailed();

    expect(User::count())->toBe(0);
});
