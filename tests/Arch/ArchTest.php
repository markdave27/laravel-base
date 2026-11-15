<?php

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Model;

arch('no debugging calls are left in the code')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsed();

arch('every model exposes a public uuid instead of its numeric id')
    ->expect('App\Models')
    ->classes()
    ->toUseTrait(HasPublicUuid::class);

arch('every module model exposes a public uuid instead of its numeric id')
    ->expect('Modules')
    ->classes()
    ->extending(Model::class)
    ->toUseTrait(HasPublicUuid::class);
