<?php

namespace App\Providers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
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
        Gate::define('administer', fn (User $user) => $user->role === 'admin');
        Gate::define('operate', fn (User $user) => in_array($user->role, ['admin', 'manager'], true));
        Gate::define('work-on', fn (User $user, Task $task) =>
            $user->can('operate') || (int) $task->assigned_user_id === $user->id
        );

        Vite::prefetch(concurrency: 3);
    }
}
