<?php

namespace Tests\Feature;
use PHPUnit\Framework\Attributes\Test;

use Fishinglog\Models\Lake;
use Fishinglog\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LakeControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $lake;

    public function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->lake = Lake::factory()->create();
    }

    #[Test]
    public function unauthenticated_user_cannot_access_lakes()
    {
        $response = $this->get('/lake');
        $response->assertRedirect('/login');
    }

    #[Test]
    public function authenticated_user_can_view_lakes_index()
    {
        $this->actingAs($this->user);

        $response = $this->get('/lake');
        $response->assertStatus(200);
        $response->assertSee($this->lake->name);
    }

    #[Test]
    public function authenticated_user_can_create_lake()
    {
        $this->actingAs($this->user);

        $response = $this->post('/lake', [
            'name' => 'Crystal Lake',
            'latitude' => 45.123456,
            'longitude' => -93.123456,
        ]);

        $response->assertRedirect('/lake');
        $this->assertDatabaseHas('lakes', [
            'name' => 'Crystal Lake',
        ]);
    }

    #[Test]
    public function authenticated_user_can_view_a_lake()
    {
        $this->actingAs($this->user);

        $response = $this->get('/lake/' . $this->lake->id);
        $response->assertStatus(200);
        $response->assertSee($this->lake->name);
        $response->assertSee('Location, Bathymetry & Topo Map');
        $response->assertSee('Bathymetry & Contours', false);
    }

    #[Test]
    public function authenticated_user_can_view_lake_with_top_catches_strip()
    {
        $this->actingAs($this->user);

        $species = \Fishinglog\Models\FishBreed::factory()->create(['name' => 'Walleye']);
        $angler = \Fishinglog\Models\Angler::factory()->create(['firstName' => 'Samantha', 'middleName' => '', 'lastName' => 'Reed']);

        \Fishinglog\Models\Record::factory()->create([
            'lakes_id' => $this->lake->id,
            'fish_breeds_id' => $species->id,
            'anglers_id' => $angler->id,
            'length' => 29.5,
            'weight' => 9.25,
            'caught' => '2026-07-20',
        ]);

        $response = $this->get('/lake/' . $this->lake->id);
        $response->assertStatus(200);
        $response->assertSee('Top 5 Lake Catches');
        $response->assertSee('29.5"', false);
        $response->assertSee('9.25 lbs');
        $response->assertSee('105.4 pts');
        $response->assertSee('Samantha Reed');
        $response->assertSee('Walleye');
        $response->assertSee('Jul 2026');
    }

    #[Test]
    public function authenticated_user_can_update_a_lake()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->actingAs($admin);

        $response = $this->put('/lake/' . $this->lake->id, [
            'id' => $this->lake->id,
            'name' => 'Updated Lake Name',
            'latitude' => 46.000000,
            'longitude' => -94.000000,
        ]);

        $response->assertRedirect('/lake/' . $this->lake->id);
        $this->assertDatabaseHas('lakes', [
            'id' => $this->lake->id,
            'name' => 'Updated Lake Name',
        ]);
    }

    #[Test]
    public function authenticated_user_can_view_create_lake_form()
    {
        $this->actingAs($this->user);

        $response = $this->get('/lake/create');
        $response->assertStatus(200);
        $response->assertSee('Log New Lake / Waterbody');
        $response->assertSee('Use Current GPS Location');
        $response->assertSee('lake-picker-map');
    }

    #[Test]
    public function create_lake_form_prepopulates_coordinates_and_detects_fishing_zone_from_query_params()
    {
        $this->actingAs($this->user);

        $detectedCode = \Fishinglog\Services\GeoZoneDetector::detectZoneCode(48.0125, -84.6210);
        $zone = null;
        if ($detectedCode !== null) {
            $zone = \Fishinglog\Models\FishingZone::firstOrCreate(
                ['code' => $detectedCode],
                ['name' => 'Test Auto-Detected Zone']
            );
        }

        $response = $this->get('/lake/create?lat=48.012500&lng=-84.621000');
        $response->assertStatus(200);
        $response->assertViewHas('lake', function (Lake $lake) use ($zone): bool {
            $coordsMatch = abs((float) $lake->latitude - 48.0125) < 0.00001
                && abs((float) $lake->longitude - (-84.6210)) < 0.00001;
            $zoneMatch = $zone === null || (string) $lake->fishing_zone_id === (string) $zone->id;

            return $coordsMatch && $zoneMatch;
        });
        $response->assertSee('48.0125', false);
        $response->assertSee('-84.621', false);
    }

    #[Test]
    public function create_lake_form_ignores_invalid_or_out_of_range_query_coordinates()
    {
        $this->actingAs($this->user);

        $response = $this->get('/lake/create?lat=999&lng=not-a-number');
        $response->assertStatus(200);
        $response->assertViewHas('lake', fn (Lake $lake): bool => $lake->latitude === null && $lake->longitude === null && $lake->fishing_zone_id === null);
    }

    #[Test]
    public function authenticated_user_can_view_edit_lake_form()
    {
        $admin = User::factory()->create(['type' => User::ADMIN_TYPE]);
        $this->actingAs($admin);

        $response = $this->get('/lake/' . $this->lake->id . '/edit');
        $response->assertStatus(200);
        $response->assertSee('Edit Lake: ' . $this->lake->name);
        $response->assertSee('Use Current GPS Location');
        $response->assertSee('lake-picker-map');
    }
}
