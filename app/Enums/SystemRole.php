<?php

namespace App\Enums;

/**
 * The three roles every installation starts with. Further roles are created
 * from the UI and are plain database rows.
 */
enum SystemRole: string
{
    /** The developer. Bypasses every permission check and owns the System panel. */
    case SuperAdmin = 'super_admin';

    /** The client's system administrator. Advanced management, no developer access. */
    case Admin = 'admin';

    /** Regular staff. Access comes only from granted permissions. */
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::User => 'User',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
