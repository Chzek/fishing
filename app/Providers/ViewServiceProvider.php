<?php

namespace Fishinglog\Providers;

use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer(
            ['record.create', 'record.edit'],
            \Fishinglog\Http\View\Composers\RecordFormComposer::class
        );

        \Illuminate\Support\Facades\View::composer(
            ['fish.breed.create', 'fish.breed.edit'],
            \Fishinglog\Http\View\Composers\FishBreedFormComposer::class
        );

        \Illuminate\Support\Facades\View::composer(
            ['expedition.crew.create'],
            \Fishinglog\Http\View\Composers\CrewFormComposer::class
        );

        \Illuminate\Support\Facades\View::composer(
            ['angler.create', 'angler.edit'],
            \Fishinglog\Http\View\Composers\AnglerFormComposer::class
        );

        // Compute admin sidebar/header alert badge counts once per request instead of 12 inline Blade queries
        \Illuminate\Support\Facades\View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            /** @var \Fishinglog\Models\User|null $user */
            $user = \Illuminate\Support\Facades\Auth::user();
            if ($user && $user->isAdmin()) {
                $unreadCount = $user->unreadNotifications()->count();
                $unlinkedCount = \Fishinglog\Models\User::doesntHave('angler')->count();
            } else {
                $unreadCount = 0;
                $unlinkedCount = 0;
            }

            $view->with([
                'adminUnreadNotificationsCount' => $unreadCount,
                'adminUnlinkedUsersCount' => $unlinkedCount,
                'adminAlertCount' => max($unreadCount, $unlinkedCount),
            ]);
        });
    }
}
