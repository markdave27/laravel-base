<?php

use App\Models\User;
use Illuminate\Support\Str;

it('assigns a time-ordered uuid on create', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    expect(Str::isUuid($first->uuid))->toBeTrue()
        ->and($first->uuid[14])->toBe('7')
        ->and($first->uuid)->not->toBe($second->uuid);
});

it('uses the uuid as the route key and hides the numeric id', function () {
    $user = User::factory()->create();

    expect($user->getRouteKey())->toBe($user->uuid)
        ->and($user->toArray())->not->toHaveKey('id')
        ->and($user->toArray())->not->toHaveKey('password')
        ->and(User::findByUuid($user->uuid)?->is($user))->toBeTrue()
        ->and(User::findByUuid((string) $user->id))->toBeNull();
});
