<?php

namespace Database\Seeders;

use App\Enums\SystemRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Development seed: the three starting roles and one account for each,
     * all with the password "password". Real installations create their
     * accounts through `php artisan base:install` instead.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        if (app()->isProduction()) {
            return;
        }

        $accounts = [
            ['Super Admin', 'superadmin@example.com', SystemRole::SuperAdmin],
            ['Admin', 'admin@example.com', SystemRole::Admin],
            ['User', 'user@example.com', SystemRole::User],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::query()->where('email', $email)->first()
                ?? User::factory()->create(['name' => $name, 'email' => $email]);

            $user->syncRoles([$role->value]);
        }
    }
}
