<?php

namespace Fishinglog\Providers;

use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Photo;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Fishinglog\Policies\AnglerPolicy;
use Fishinglog\Policies\ExpeditionPolicy;
use Fishinglog\Policies\FishBreedPolicy;
use Fishinglog\Policies\LakePolicy;
use Fishinglog\Policies\LurePolicy;
use Fishinglog\Policies\PhotoPolicy;
use Fishinglog\Policies\RecordPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Record::class => RecordPolicy::class,
        Photo::class => PhotoPolicy::class,
        Angler::class => AnglerPolicy::class,
        Expedition::class => ExpeditionPolicy::class,
        Lake::class => LakePolicy::class,
        Lure::class => LurePolicy::class,
        FishBreed::class => FishBreedPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        // Authorization for Pulse
        Gate::define('viewPulse', function (User $user) {
            return $user->isAdmin();
        });
    }
}
