<?php

namespace Fishinglog\Providers;

use Fishinglog\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || request()->header('X-Forwarded-Proto') === 'https' || str_starts_with(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Paginator::useTailwind();

        // Ensure Livewire re-applies Fishinglog auth and admin middleware on /livewire/update requests
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::addPersistentMiddleware([
                \Fishinglog\Http\Middleware\Authenticate::class,
                \Fishinglog\Http\Middleware\IsAdmin::class,
            ]);
        }

        // Disable Debugbar on mobile devices and boat field catch route
        if (class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
            $userAgent = request()->header('User-Agent', '');
            $isMobile = preg_match('/(android|bb\d+|meego).+mobile|blackberry|iphone|ipod|opera mini|iemobile|mobile/i', $userAgent)
                || request()->is('record/quick');

            if ($isMobile) {
                \Barryvdh\Debugbar\Facades\Debugbar::disable();
            }
        }

        // Allow Spatie backup to use native mariadb-dump while keeping DB_CONNECTION=mysql
        if (class_exists(\Spatie\Backup\Tasks\Backup\DbDumperFactory::class) && (config('database.connections.mysql.dump_driver') === 'mariadb' || config('database.connections.mysql.dump_use_mariadb', false))) {
            \Spatie\Backup\Tasks\Backup\DbDumperFactory::extend('mysql', fn () => new \Spatie\DbDumper\Databases\MariaDb());
        }
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }
}
