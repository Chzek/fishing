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

        $userAgent = (string) request()->header('User-Agent', '');
        $isPlaywright = $this->app->environment('local')
            && (request()->hasHeader('X-Playwright-Test') || str_contains($userAgent, 'HeadlessChrome'));

        // Disable Debugbar on mobile devices, boat field catch route, and local Playwright runs
        if (class_exists(\Barryvdh\Debugbar\Facades\Debugbar::class)) {
            $isMobile = preg_match('/(android|bb\d+|meego).+mobile|blackberry|iphone|ipod|opera mini|iemobile|mobile/i', $userAgent)
                || request()->is('record/quick');

            if ($isMobile || $isPlaywright) {
                \Barryvdh\Debugbar\Facades\Debugbar::disable();
            }
        }

        // Suppress Telescope and Pulse DB recording during local Playwright E2E runs
        if ($isPlaywright) {
            if (class_exists(\Laravel\Telescope\Telescope::class)) {
                \Laravel\Telescope\Telescope::stopRecording();
            }

            if (class_exists(\Laravel\Pulse\Facades\Pulse::class)) {
                \Laravel\Pulse\Facades\Pulse::stopRecording();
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
