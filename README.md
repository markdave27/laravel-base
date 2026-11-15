# Laravel Base

A reusable starting point for Laravel projects. Clone it, run one install command, and you have an admin dashboard with user accounts, roles, permissions and two-factor authentication ready before writing any project code.

It supports two kinds of project, chosen at install time:

| Mode | Use it for |
|---|---|
| **Local** | A private company or on-premise system: one organisation, one database. |
| **SaaS** | A product sold to many client organisations (tenants) on one deployment. |

> **Status:** work in progress. Steps 1 and 2 (part 1) of the build plan are done. The mode is recorded at install, but the SaaS-specific features (tenants, plans, billing) are not built yet. See [Roadmap](#roadmap) for what is and is not included today.

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Usage guide](#usage-guide)
- [User types and access](#user-types-and-access)
- [Packages](#packages)
- [Project structure](#project-structure)
- [Development](#development)
- [Roadmap](#roadmap)

## Requirements

| Tool | Version |
|---|---|
| PHP | 8.3 or newer (built on 8.4), with `intl`, `mbstring`, `bcmath`, `pdo_sqlite` or `pdo_mysql` |
| Composer | 2.x |
| Node.js and npm | 20 or newer |
| Database | SQLite (default) or MySQL / MariaDB / PostgreSQL |

Laragon, Herd, Valet or `php artisan serve` all work as the local web server.

## Installation

### 1. Get the code and dependencies

```bash
git clone <your-repository-url> my-project
cd my-project

composer install
npm install
npm run build
```

### 2. Create the environment file

```bash
cp .env.example .env        # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

The default database is SQLite, which needs no setup. To use MySQL instead, edit `.env` before the next step:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=my_project
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Run the installer

```bash
php artisan base:install
```

The installer asks for:

1. **What you are building** — Local or SaaS.
2. **Application name.**
3. **Super Admin account** — the developer's own account (name, email, password).
4. **Admin account** — the client's system administrator (optional; can be created later from the UI).

It then writes your choices to `.env`, runs the migrations, creates the three starting roles with their permissions, and creates the accounts.

To run it without prompts (for scripts and deployments):

```bash
php artisan base:install --no-interaction \
  --mode=local \
  --name="My Project" \
  --super-email=dev@example.com --super-password="a-strong-password" \
  --admin-email=admin@example.com --admin-password="a-strong-password"
```

Add `--force` to run it in production and `--no-env` to leave `.env` untouched.

### 4. Open the application

```bash
php artisan serve
```

| Panel | URL | Who signs in here |
|---|---|---|
| Admin panel | `http://localhost:8000/admin` | Everyone |
| System panel | `http://localhost:8000/system` | Super Admin only |

### Demo accounts (development only)

Instead of step 3 you can load three demo accounts. This wipes the database, and is skipped in production:

```bash
php artisan migrate:fresh --seed
```

| Email | Role | Password |
|---|---|---|
| `superadmin@example.com` | Super Admin | `password` |
| `admin@example.com` | Admin | `password` |
| `user@example.com` | User | `password` |

## Usage guide

### Managing users

**Admin panel → Access → Users.** Needs the user permissions (Admin has them by default).

- **Create** a user with a name, email, password and one or more roles. Accounts created here are marked as email-verified.
- **Edit** a user. Leave the password empty to keep the current one.
- **Suspend / Reactivate** from the row menu. A suspended account cannot open any panel.
- **Delete** from the edit page. You cannot delete or suspend your own account.

### Managing roles and permissions

**Admin panel → Access → Roles.**

- **Create a custom role** by naming it and ticking the permissions it should have. Permissions are grouped per screen (view, create, update, delete and so on).
- Assign the role to users from the Users screen.
- You can only tick permissions that you hold yourself. Permissions above your own access are left unchanged when you save.

After adding a new admin screen or module, create its permissions with:

```bash
php artisan db:seed --class=RoleSeeder
```

This is safe to run repeatedly and does not reset roles that already exist.

### Two-factor authentication (2FA)

Each user turns it on from their own **profile page** (user menu, top right). Two methods are available:

- **Authenticator app** (Google Authenticator, Authy, 1Password and similar), with recovery codes.
- **Email code** sent at sign-in.

2FA is optional for now; enforcing it per role is on the roadmap.

### Email verification and password reset

Both are on by default for the Admin panel. Self-registration is off by default. Change these in `.env`:

```dotenv
BASE_REGISTRATION=false
BASE_EMAIL_VERIFICATION=true
BASE_PASSWORD_RESET=true
```

Mail is written to `storage/logs/laravel.log` until you set a real mailer in `.env` (`MAIL_MAILER`, `MAIL_HOST` and so on).

### Record IDs in URLs

Records are identified by a UUID in every URL, never by their numeric database ID:

```
/admin/users/019a8f3e-7c21-7b8a-9d42-5e1f0c3a6b7d/edit
```

Requesting a record by its numeric ID returns "not found". To give a new model the same behaviour, add a `uuid` column and the trait:

```php
// migration
$table->uuid('uuid')->unique();

// model
use App\Models\Concerns\HasPublicUuid;

class Product extends Model
{
    use HasPublicUuid;
}
```

An automated test fails if any model is missing the trait.

Known exception: the email-verification link sent by Filament still contains the user's own numeric ID. The link is signed and only sent to that user. Replacing it is on the roadmap.

### Modules

Business features are meant to live in `Modules/<Name>` so they can be copied between projects.

```bash
php artisan module:make Inventory     # create a module
php artisan module:list               # list modules and their status
php artisan module:disable Inventory  # switch a module off
php artisan module:enable Inventory   # switch it back on
```

On/off state is stored in the `module_statuses` database table. A module with no stored state is on. The screen for toggling modules from the System panel is on the roadmap.

## User types and access

Three roles exist from the start. More can be created from the Roles screen.

| Role | Intended for | Access |
|---|---|---|
| **Super Admin** | The developer | Everything. Passes every permission check. The only role that can open the System panel. |
| **Admin** | The client's system administrator | The Admin panel, with every Admin panel permission by default: manage users and roles. No System panel. |
| **User** | Regular staff | The Admin panel dashboard and their own profile. Nothing else until a role grants it. |
| **Custom roles** | Anything in between | Exactly the permissions ticked for that role. |

Rules that always apply, whatever a role's permissions are:

- Super Admin accounts and the Super Admin role are invisible to everyone who is not a Super Admin.
- Only a Super Admin can give someone the Super Admin role.
- The Admin role can be viewed by an Admin but only edited by a Super Admin.
- Nobody can grant or remove a permission they do not hold themselves.
- The last remaining Super Admin cannot be deleted or demoted.
- The three starting roles cannot be renamed or deleted.
- A suspended account cannot open any panel.

### What each role can reach today

| Feature | Super Admin | Admin | User |
|---|---|---|---|
| Admin panel dashboard (`/admin`) | Yes | Yes | Yes |
| Own profile and 2FA setup | Yes | Yes | Yes |
| Users: view, create, edit, suspend, delete | Yes | Yes, except Super Admin accounts | No |
| Roles: view, create, edit, delete | Yes | Yes, except the Super Admin and Admin roles | No |
| Assign the Super Admin role | Yes | No | No |
| System panel (`/system`) | Yes | No | No |

## Packages

### Installed: application packages

| Package | What it does | Where it shows up | Who can use it |
|---|---|---|---|
| [`laravel/framework`](https://laravel.com) 13 | The framework: routing, database, queues, mail, notifications, scheduler. | Everywhere | — |
| [`filament/filament`](https://filamentphp.com) 5 | The admin dashboard: panels, forms, tables, sign-in, profile, email verification, password reset, 2FA. | `/admin` and `/system` | Admin panel: every active account. System panel: Super Admin only. |
| [`bezhansalleh/filament-shield`](https://github.com/bezhanSalleh/filament-shield) 4 | Creates a permission for every admin screen and provides the role editor. Extended here with the hierarchy rules listed above. | Admin panel → Access → Roles | Super Admin; Admin and custom roles holding the role permissions. |
| [`spatie/laravel-permission`](https://spatie.be/docs/laravel-permission) 8 | Stores roles and permissions and answers "may this user do that?". | Behind every screen and action | Used by the system; managed through the Users and Roles screens. |
| [`nwidart/laravel-modules`](https://laravelmodules.com) 13 | Splits business features into self-contained modules that can be switched on and off. | `Modules/` folder, `module:*` commands | Developer, by command line. A Super Admin screen is planned. |
| [`spatie/laravel-settings`](https://github.com/spatie/laravel-settings) 3 | Stores typed application settings in the database so they can be edited from the UI. | Installed and migrated; no settings screens yet | Planned: Super Admin for all settings, Admin for business settings. |
| [`laravel/tinker`](https://github.com/laravel/tinker) | Interactive console for inspecting the application. | `php artisan tinker` | Developer, by command line. |

### Installed: development packages

These are used only while developing and testing. They are not needed on a production server (`composer install --no-dev`).

| Package | What it does | How to run it |
|---|---|---|
| [`pestphp/pest`](https://pestphp.com) 5, with the Laravel and Livewire plugins | Automated tests, including tests of the admin screens and architecture rules. | `vendor/bin/pest` |
| [`larastan/larastan`](https://github.com/larastan/larastan) 3 | Static analysis: finds type errors and bugs without running the code. | `vendor/bin/phpstan analyse` |
| [`laravel/pint`](https://laravel.com/docs/pint) | Fixes code style automatically. | `vendor/bin/pint` |
| [`laravel/pail`](https://laravel.com/docs/logging#tailing-log-messages-using-pail) | Live log viewer in the terminal. Linux and macOS only. | `php artisan pail` |
| `laravel/pao` | Compact output from the test and quality tools. | Automatic |
| `fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision` | Fake data for tests, mock objects, readable error output. | Used by the tests |

### Planned packages (not installed yet)

These are part of the approved plan and will be added step by step. "S" is the System panel (Super Admin); "A" is the Admin panel.

| Area | Package | What it will do | Managed at | Mode |
|---|---|---|---|---|
| Sign-in | `laravel/socialite` | Sign in with Google, Microsoft, Facebook, GitHub. | S | Both |
| Sign-in | `spatie/laravel-passkeys` | Passwordless sign-in with passkeys. | S, own profile | Both |
| Sign-in | `rappasoft/laravel-authentication-log` | Login history and new-device alerts. | A, own profile | Both |
| Sign-in | Filament impersonation plugin | Sign in as a user for support, logged. | S, A (limited) | Both |
| API | `laravel/sanctum` | API tokens for mobile apps and third parties. | S, own profile | Both |
| API | `spatie/laravel-query-builder` | Filtering, sorting and pagination for API endpoints. | — | Both |
| API | `dedoc/scramble` | API documentation generated from the code. | S | Both |
| API | `saloonphp/saloon` | Structured clients for third-party APIs. | S | Both |
| API | `spatie/laravel-webhook-client`, `-server` | Receive and send signed webhooks. | S | Both |
| Tracking | `spatie/laravel-activitylog` | Records who changed what, with before and after values. | A, S | Both |
| Content | `spatie/laravel-medialibrary` | File and image attachments. | S | Both |
| Content | `maatwebsite/excel`, `spatie/laravel-pdf` | Excel and PDF output for reports. | Reports | Both |
| Content | `spatie/laravel-translation-loader` | Edit interface text per language. | A | Both |
| Notifications | `laravel/reverb` | Real-time in-app notifications. | S | Both |
| Notifications | In-house SMS channel (Twilio, Vonage, custom) | SMS notifications and phone verification. | S | Both |
| Monitoring | `spatie/laravel-health` | System health checks and alerts. | S | Both |
| Monitoring | `laravel/pulse` | Performance dashboard. | S | Both |
| Monitoring | `laravel/telescope` | Request and query inspector. | S | Development |
| Monitoring | `laravel/horizon` | Queue dashboard (Linux servers). | S | Both |
| Monitoring | `spatie/laravel-schedule-monitor` | Scheduled task history. | S | Both |
| Monitoring | `opcodesio/log-viewer` | Read logs in the browser. | S | Both |
| Monitoring | `sentry/sentry-laravel` | Error tracking. | S | Both |
| Operations | `spatie/laravel-backup` | Scheduled backups. | S, A (run and download) | Both |
| Features | `laravel/pennant` | Feature flags and plan limits. | S | Both |
| Security | `spatie/laravel-csp` | Content Security Policy headers. | S | Both |
| Security | `spatie/laravel-personal-data-export` | Personal data export and deletion. | A, own profile | Both |
| SaaS | `laravel/cashier` | Subscriptions and billing. | S, tenant Admin | SaaS |
| Quality | `rector/rector`, `laravel/boost`, `barryvdh/laravel-debugbar`, `barryvdh/laravel-ide-helper` | Automated upgrades, AI-assistant context, debug toolbar, IDE autocompletion. | — | Development |

## Project structure

```
app/
  Console/Commands/BaseInstall.php     The base:install command
  Enums/SystemRole.php                 The three starting roles
  Filament/Admin/Resources/            Admin panel screens (Users, Roles)
  Models/Concerns/HasPublicUuid.php    UUID-in-URL trait
  Policies/                            Who may do what to users and roles
  Providers/Filament/                  Admin and System panel definitions
  Support/Access/AccessGuard.php       Role and permission hierarchy rules
  Support/Modules/DatabaseActivator.php  Module on/off state in the database
config/base.php                        Mode and feature switches
database/seeders/RoleSeeder.php        Starting roles and permissions
Modules/                               Business modules (created as needed)
tests/                                 Pest tests (Arch and Feature)
```

## Development

```bash
vendor/bin/pest               # run the tests
vendor/bin/pint               # fix code style
vendor/bin/phpstan analyse    # static analysis
composer run dev              # web server, queue worker and Vite together
```

The GitHub Actions workflow in `.github/workflows/ci.yml` runs the security audit, code style check, static analysis and tests on every push.

Conventions:

- Every model uses `HasPublicUuid`; never put a numeric ID in a URL or API response.
- Every admin screen is protected by a policy, and hierarchy rules go through `AccessGuard`.
- Every feature ships with tests.

## Roadmap

| Step | Scope | Status |
|---|---|---|
| 1 | Skeleton: panels, roles, UUIDs, module state, installer, test and CI tooling | Done |
| 2 | Identity: user and role management, 2FA, suspension | Done |
| 2 | Identity: social login, passkeys, login history, impersonation, password and session policy, UUID in verification links | Planned |
| 3 | Activity log, menu manager, notifications (mail, SMS), settings screens, media, translations | Planned |
| 4 | CRUD generator and a sample module | Planned |
| 5 | API endpoints, tokens, documentation, integrations, webhooks | Planned |
| 6 | Health, monitoring, logs, backups, maintenance tools | Planned |
| 7 | Module Manager and Package Inventory screens | Planned |
| 8 | Reports with export and scheduling | Planned |
| 9 | SaaS layer: tenants, plans, billing, invitations | Planned |
| 10 | Security hardening, data privacy, deployment guide | Planned |
