<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * @property string $uuid
 * @property string $name
 * @property string $guard_name
 */
class Permission extends SpatiePermission
{
    use HasPublicUuid;
}
