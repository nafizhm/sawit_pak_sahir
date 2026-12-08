<?php

namespace App\Providers;

use App\Models\User;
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
        Gate::define('manage-plantation', fn (User $user): bool => $user->is_super_admin === true);
        Gate::define('enter-application', fn (User $user): bool => $user->canSignIn());
        Gate::define('menu-access', fn (User $user, string $menu, string $action = 'read'): bool => $user->hasMenuAccess($menu, $action));
    }
}
