<?php

namespace Tests\Feature;

use Fishinglog\Livewire\Modals\QuickCatchModal;
use Fishinglog\Models\Angler;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\FishBreed;
use Fishinglog\Models\Lake;
use Fishinglog\Models\Lure;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuickCatchModalLivewireTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function quick_catch_modal_mounts_with_default_state()
    {
        $user = User::factory()->create();
        $angler = Angler::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->assertSet('isOpen', false)
            ->assertSet('anglers_id', (string) $angler->id)
            ->assertSet('caught', date('Y-m-d'))
            ->assertSet('released', true);
    }

    #[Test]
    public function quick_catch_modal_opens_and_prefills_contextual_parameters()
    {
        $user = User::factory()->create();
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $lake = Lake::factory()->create(['latitude' => 45.123456, 'longitude' => -78.654321]);
        $breed = FishBreed::factory()->create();
        $expedition = Expedition::create([
            'description' => 'Annual Summer Trip',
            'start' => date('Y-m-d'),
            'finish' => date('Y-m-d'),
        ]);
        $lure = Lure::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->dispatch('open-quick-catch', [
                'lake_id' => $lake->id,
                'species_id' => $breed->id,
                'expedition_id' => $expedition->id,
                'lure_id' => $lure->id,
                'latitude' => 45.123456,
                'longitude' => -78.654321,
            ])
            ->assertSet('isOpen', true)
            ->assertSet('lakes_id', (string) $lake->id)
            ->assertSet('fish_breeds_id', (string) $breed->id)
            ->assertSet('expeditions_id', (string) $expedition->id)
            ->assertSet('lures_id', (string) $lure->id)
            ->assertSet('latitude', 45.123456)
            ->assertSet('longitude', -78.654321);
    }

    #[Test]
    public function quick_catch_modal_validates_required_fields()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->set('isOpen', true)
            ->set('anglers_id', '')
            ->set('lakes_id', '')
            ->set('fish_breeds_id', '')
            ->set('length', null)
            ->call('save')
            ->assertHasErrors(['anglers_id', 'lakes_id', 'fish_breeds_id', 'length']);
    }

    #[Test]
    public function quick_catch_modal_saves_catch_and_dispatches_events()
    {
        $user = User::factory()->create();
        $angler = Angler::factory()->create(['user_id' => $user->id]);
        $lake = Lake::factory()->create();
        $breed = FishBreed::factory()->create();
        $lure = Lure::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->set('anglers_id', (string) $angler->id)
            ->set('lakes_id', (string) $lake->id)
            ->set('fish_breeds_id', (string) $breed->id)
            ->set('lures_id', (string) $lure->id)
            ->set('length', 21.5)
            ->set('weight', 5.3)
            ->set('caught', date('Y-m-d'))
            ->set('released', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('statusType', 'success')
            ->assertDispatched('catch-saved')
            ->assertDispatched('refresh-records')
            ->assertDispatched('refresh-map');

        $this->assertDatabaseHas('records', [
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'fish_breeds_id' => $breed->id,
            'lures_id' => $lure->id,
            'length' => 21.5,
            'weight' => 5.3,
            'released' => 1,
        ]);
    }

    #[Test]
    public function quick_catch_modal_closes_and_clears_messages()
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->set('isOpen', true)
            ->set('statusMessage', 'Old message')
            ->dispatch('close-quick-catch')
            ->assertSet('isOpen', false)
            ->assertSet('statusMessage', null);
    }

    #[Test]
    public function quick_catch_modal_auto_selects_nearby_lake_and_resets_stale_coordinates(): void
    {
        $user = User::factory()->create();
        $nearbyLake = Lake::factory()->create([
            'name' => 'Context Pin Nearby Lake',
            'latitude' => 48.012500,
            'longitude' => -84.621000,
        ]);

        // Pin very close to nearbyLake without specifying lake_id -> auto-selects it
        $component = Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->dispatch('open-quick-catch', [
                'latitude' => 48.013000,
                'longitude' => -84.621500,
            ])
            ->assertSet('isOpen', true)
            ->assertSet('latitude', 48.013)
            ->assertSet('longitude', -84.6215)
            ->assertSet('lakes_id', (string) $nearbyLake->id);

        // Pin far from any lake (remote ocean point) -> clears lakes_id instead of keeping stale lake
        $component
            ->dispatch('open-quick-catch', [
                'latitude' => 0.0,
                'longitude' => 0.0,
            ])
            ->assertSet('latitude', 0.0)
            ->assertSet('longitude', 0.0)
            ->assertSet('lakes_id', null);

        // Reopen without coordinates -> resets latitude/longitude so stale pins do not leak
        $component
            ->dispatch('open-quick-catch')
            ->assertSet('latitude', null)
            ->assertSet('longitude', null);
    }

    #[Test]
    public function quick_catch_modal_accepts_livewire_named_event_parameters_from_tacklebox_and_expeditions(): void
    {
        $user = User::factory()->create();
        $lake = Lake::factory()->create(['latitude' => 48.012500, 'longitude' => -84.621000]);
        $lure = Lure::factory()->create();
        $expedition = Expedition::create([
            'description' => 'Named Param Trip',
            'start' => date('Y-m-d'),
            'finish' => date('Y-m-d'),
        ]);

        // 1. LureCatalog dispatches top-level named lure_id
        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->dispatch('open-quick-catch', lure_id: (string) $lure->id)
            ->assertSet('isOpen', true)
            ->assertSet('lures_id', (string) $lure->id);

        // 2. expedition/show.blade.php dispatches top-level named expedition_id
        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->dispatch('open-quick-catch', expedition_id: (string) $expedition->id)
            ->assertSet('isOpen', true)
            ->assertSet('expeditions_id', (string) $expedition->id);

        // 3. Explicit params array wrapper
        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->dispatch('open-quick-catch', params: [
                'latitude' => 48.0125,
                'longitude' => -84.6210,
            ])
            ->assertSet('isOpen', true)
            ->assertSet('latitude', 48.0125)
            ->assertSet('longitude', -84.621);

        // 4. Multiple top-level named parameters including coordinates and lake_id
        Livewire::actingAs($user)
            ->test(QuickCatchModal::class)
            ->dispatch('open-quick-catch', latitude: 48.0125, longitude: -84.6210, lake_id: (string) $lake->id)
            ->assertSet('isOpen', true)
            ->assertSet('latitude', 48.0125)
            ->assertSet('longitude', -84.621)
            ->assertSet('lakes_id', (string) $lake->id);
    }
}
