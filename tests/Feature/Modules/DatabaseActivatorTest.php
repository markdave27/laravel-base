<?php

use App\Support\Modules\DatabaseActivator;
use Illuminate\Support\Facades\Schema;
use Nwidart\Modules\Contracts\ActivatorInterface;

it('is the configured module activator', function () {
    expect(app(ActivatorInterface::class))->toBeInstanceOf(DatabaseActivator::class);
});

it('treats a module with no stored status as enabled', function () {
    expect((new DatabaseActivator(app()))->hasStatus('Inventory', true))->toBeTrue();
});

it('stores module toggles in the database', function () {
    $activator = new DatabaseActivator(app());

    $activator->setActiveByName('Inventory', false);

    expect($activator->hasStatus('Inventory', false))->toBeTrue()
        ->and((new DatabaseActivator(app()))->hasStatus('Inventory', true))->toBeFalse();

    $activator->setActiveByName('Inventory', true);

    expect($activator->hasStatus('Inventory', true))->toBeTrue();
    $this->assertDatabaseCount('module_statuses', 1);
});

it('falls back to the default before the table exists', function () {
    Schema::drop('module_statuses');

    expect((new DatabaseActivator(app()))->hasStatus('Inventory', true))->toBeTrue();
});
