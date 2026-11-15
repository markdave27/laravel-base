<?php

namespace App\Models;

use App\Enums\SystemRole;
use App\Models\Concerns\HasPublicUuid;
use App\Support\Access\AccessGuard;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use LogicException;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property string $uuid
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $suspended_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUuid, HasRoles, Notifiable;

    use InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, InteractsWithEmailAuthentication;

    /**
     * Defaults for columns the database fills in, so a model that was just
     * created in memory answers the same as one loaded from the database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'suspended_at' => null,
        'app_authentication_secret' => null,
        'app_authentication_recovery_codes' => null,
        'has_email_authentication' => false,
    ];

    /**
     * Registered in booting() rather than booted() so it runs before the
     * permission package's own deleting listener, which detaches the roles
     * this check depends on.
     */
    protected static function booting(): void
    {
        // Last line of defence, whatever screen or script makes the change.
        static::deleting(function (User $user): void {
            if (app(AccessGuard::class)->isLastSuperAdmin($user)) {
                throw new LogicException('The only Super Admin cannot be deleted.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(SystemRole::SuperAdmin->value);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(SystemRole::Admin->value);
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    public function suspend(): void
    {
        $this->forceFill(['suspended_at' => now()])->save();
    }

    public function reactivate(): void
    {
        $this->forceFill(['suspended_at' => null])->save();
    }

    /**
     * Suspended accounts get in nowhere. The System panel is the developer's
     * panel: Super Admin only. Every other panel is open to any active account.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isSuspended()) {
            return false;
        }

        if ($panel->getId() === 'system') {
            return $this->isSuperAdmin();
        }

        return true;
    }
}
