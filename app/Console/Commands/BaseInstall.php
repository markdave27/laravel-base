<?php

namespace App\Console\Commands;

use App\Enums\SystemRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class BaseInstall extends Command
{
    protected $signature = 'base:install
        {--mode= : local or saas}
        {--name= : Application name}
        {--super-name= : Super Admin (developer) name}
        {--super-email= : Super Admin (developer) email}
        {--super-password= : Super Admin (developer) password}
        {--admin-name= : Admin (system administrator) name}
        {--admin-email= : Admin (system administrator) email}
        {--admin-password= : Admin (system administrator) password}
        {--no-env : Do not write the choices to the .env file}
        {--force : Run without confirmation in production}';

    protected $description = 'Set up this installation: choose Local or SaaS mode, migrate, and create the first accounts';

    public function handle(): int
    {
        if ($this->laravel->isProduction() && ! $this->option('force')
            && ! confirm('The application is in production. Continue?', false)) {
            return self::FAILURE;
        }

        $mode = $this->option('mode') ?? select(
            label: 'What are you building?',
            options: [
                'local' => 'Local / private company - one organisation',
                'saas' => 'SaaS - many client organisations (tenants)',
            ],
            default: (string) config('base.mode', 'local'),
        );

        if (! in_array($mode, ['local', 'saas'], true)) {
            $this->components->error('Mode must be "local" or "saas".');

            return self::FAILURE;
        }

        $appName = $this->option('name') ?? ($this->input->isInteractive()
            ? text('Application name', default: (string) config('app.name'), required: true)
            : (string) config('app.name'));

        $super = $this->collectAccount('super', 'Super Admin (developer)', required: true);
        if ($super === false) {
            return self::FAILURE;
        }

        $admin = $this->collectAccount('admin', 'Admin (system administrator)', required: false);
        if ($admin === false) {
            return self::FAILURE;
        }

        if (! $this->option('no-env')) {
            $this->writeEnv(['APP_NAME' => $appName, 'BASE_MODE' => $mode]);
        }

        config(['app.name' => $appName, 'base.mode' => $mode]);

        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);

        $this->createAccount($super, SystemRole::SuperAdmin);

        if ($admin !== null) {
            $this->createAccount($admin, SystemRole::Admin);
        }

        $this->components->info("Installed in {$mode} mode.");
        $this->components->bulletList([
            'System panel (Super Admin): '.url('/system'),
            'Admin panel: '.url('/admin'),
        ]);

        return self::SUCCESS;
    }

    /**
     * @return array{name: string, email: string, password: string}|false|null
     *                                                                         null when an optional account is skipped, false on invalid input
     */
    private function collectAccount(string $key, string $label, bool $required): array|false|null
    {
        $email = $this->option("{$key}-email");

        if ($email === null && ! $this->input->isInteractive()) {
            if ($required) {
                $this->components->error("--{$key}-email and --{$key}-password are required when not interactive.");

                return false;
            }

            return null;
        }

        if ($email === null && ! $required && ! confirm("Create an {$label} account now?", true)) {
            return null;
        }

        $account = [
            'name' => $this->option("{$key}-name") ?? ($this->input->isInteractive() ? text("{$label} name", required: true) : $label),
            'email' => $email ?? text("{$label} email", required: true),
            'password' => $this->option("{$key}-password") ?? ($this->input->isInteractive() ? password("{$label} password", required: true) : ''),
        ];

        $validator = Validator::make($account, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', Password::min(8)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->components->error("{$label}: {$message}");
            }

            return false;
        }

        return $account;
    }

    /**
     * @param  array{name: string, email: string, password: string}  $account
     */
    private function createAccount(array $account, SystemRole $role): void
    {
        $user = User::query()->where('email', $account['email'])->first() ?? new User;

        $user->forceFill([
            'name' => $account['name'],
            'email' => $account['email'],
            'password' => $account['password'],
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $user->syncRoles([$role->value]);

        $this->components->twoColumnDetail($role->label(), $account['email']);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function writeEnv(array $values): void
    {
        $path = $this->laravel->environmentFilePath();

        if (! is_file($path) || ! is_writable($path)) {
            $this->components->warn('.env is missing or not writable; set these yourself: '.json_encode($values));

            return;
        }

        $content = (string) file_get_contents($path);

        foreach ($values as $key => $value) {
            $line = $key.'='.(preg_match('/^[A-Za-z0-9_.:\/-]*$/', $value) ? $value : '"'.addcslashes($value, '"\\').'"');
            $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

            $content = preg_match($pattern, $content)
                ? (string) preg_replace_callback($pattern, fn (): string => $line, $content, 1)
                : rtrim($content).PHP_EOL.$line.PHP_EOL;
        }

        file_put_contents($path, $content);
    }
}
