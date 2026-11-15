<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Catch lazy loading, silently discarded attributes and missing
        // attributes during development instead of in production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Super Admin (the developer account) passes every permission check.
        // Returning null lets normal policies and permissions decide for
        // everyone else.
        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);
    }
}
