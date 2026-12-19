<?php

namespace App\Providers;

use App\Support\Modules\ModuleRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Loads every module under modules/: migrations, admin routes, public routes, and boot hooks.
 */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class, function () {
            $registry = new ModuleRegistry(base_path('modules'));
            $registry->discover();

            return $registry;
        });
    }

    public function boot(ModuleRegistry $modules): void
    {
        // Super admins pass every permission check; everyone else needs explicit permissions.
        Gate::before(fn ($user) => method_exists($user, 'hasRole') && $user->hasRole('super-admin') ? true : null);

        foreach ($modules->all() as $module) {
            if (is_dir($migrations = $module->path('database/migrations'))) {
                $this->loadMigrationsFrom($migrations);
            }

            if (! $this->app->routesAreCached()) {
                if (is_file($admin = $module->path('routes/admin.php'))) {
                    Route::middleware(['web', 'auth', 'admin'])
                        ->prefix('admin')
                        ->name('admin.')
                        ->group($admin);
                }
                if (is_file($public = $module->path('routes/public.php'))) {
                    Route::middleware('web')->group($public);
                }
                if (is_file($api = $module->path('routes/api.php'))) {
                    // Device API (Android sender): bearer tokens, no session, no CSRF.
                    Route::middleware('api')->prefix('api')->group($api);
                }
            }

            if ($module->commands !== []) {
                $this->commands($module->commands);
            }
            $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $module->schedule($schedule));

            $module->boot();
        }

        // Overlap locks live in files, not the cache store: on a fresh server the database cache tables only
        // exist after simping:post-deploy has migrated, and that command itself runs from the scheduler.
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->useCache('file'));
    }
}
