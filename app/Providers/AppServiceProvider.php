<?php

namespace App\Providers;

use App\Models\User;
use App\PlantationReminders;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
    public function boot(PlantationReminders $reminders): void
    {
        View::composer('admin.layout', function (ViewInstance $view) use ($reminders): void {
            $user = auth()->user();
            $view->with('reminderCount', $user?->can('menu-access', ['plantation_reminders', 'read']) ? $reminders->forUser($user)->count() : 0);
        });
        Gate::define('manage-plantation', fn (User $user): bool => $user->is_super_admin === true);
        Gate::define('enter-application', fn (User $user): bool => $user->canSignIn());
        Gate::define('menu-access', fn (User $user, string $menu, string $action = 'read'): bool => $user->hasMenuAccess($menu, $action));
    }
}
