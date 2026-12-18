<?php

namespace Tests\Feature;

use Database\Seeders\BadgeCatalogSeeder;
use Fishinglog\Models\Angler;
use Fishinglog\Models\Lake;
use Fishinglog\Models\LakeDailyWeather;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Fishinglog\Services\BadgeEvaluatorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WaveThreePerformanceAndCorrectnessTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function sync_pull_limit_one_without_since_returns_lightweight_connectivity_probe(): void
    {
        Config::set('services.nas.token', 'probe-test-token');
        Record::factory()->count(2)->create();

        $response = $this->withToken('probe-test-token')
            ->getJson('/api/v1/sync/pull?limit=1');

        $response->assertStatus(200);
        $response->assertExactJson([
            'status' => 'ok',
            'server_timestamp' => $response->json('server_timestamp'),
        ]);
    }

    #[Test]
    public function badge_weather_evaluators_match_only_the_exact_catch_date(): void
    {
        $this->seed(BadgeCatalogSeeder::class);

        $angler = Angler::factory()->create();
        $lake = Lake::factory()->create();

        // Storm and falling barometer happened on July 1, NOT August 15
        LakeDailyWeather::create([
            'lakes_id' => $lake->id,
            'date' => '2026-07-01',
            'weather_condition' => 'Thunderstorm',
            'wind_speed_max' => 30.0,
            'pressure_trend' => 'falling',
            'window_pressure_delta' => -0.15,
        ]);

        // Clear calm day on August 15
        LakeDailyWeather::create([
            'lakes_id' => $lake->id,
            'date' => '2026-08-15',
            'weather_condition' => 'Clear sky',
            'wind_speed_max' => 5.0,
            'pressure_trend' => 'steady',
            'window_pressure_delta' => 0.0,
        ]);

        $calmCatch = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'temperature' => 68.0,
            'caught' => '2026-08-15',
        ]);

        $evaluator = app(BadgeEvaluatorService::class);
        $awardedCalm = $evaluator->evaluateAngler($angler, $calmCatch);

        // Must NOT award storm or pressure-drop badges for a calm-day catch on the same lake
        $this->assertFalse($awardedCalm->contains(fn ($ab) => $ab->badge?->rule_type === 'weather_storm_rain'));
        $this->assertFalse($awardedCalm->contains(fn ($ab) => $ab->badge?->rule_type === 'weather_pressure_drop'));

        // Now log a catch on the actual storm/pressure-drop date (2026-07-01) -> SHOULD qualify
        $stormCatch = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'temperature' => 65.0,
            'caught' => '2026-07-01',
        ]);

        $awardedStorm = $evaluator->evaluateAngler($angler, $stormCatch);
        $this->assertTrue($awardedStorm->contains(fn ($ab) => $ab->badge?->rule_type === 'weather_storm_rain'));
        $this->assertTrue($awardedStorm->contains(fn ($ab) => $ab->badge?->rule_type === 'weather_pressure_drop'));
    }

    #[Test]
    public function plural_records_route_redirects_to_valid_catch_directory(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/records')
            ->assertRedirect(route('record.directory'));
    }

    #[Test]
    public function performance_and_sync_indexes_exist_on_core_tables(): void
    {
        $recordIndexes = array_column(Schema::getIndexes('records'), 'name');
        $lakeIndexes = array_column(Schema::getIndexes('lakes'), 'name');
        $lureIndexes = array_column(Schema::getIndexes('lures'), 'name');

        $this->assertContains('records_deleted_caught_idx', $recordIndexes);
        $this->assertContains('records_sync_status_idx', $recordIndexes);
        $this->assertContains('lakes_lat_lng_idx', $lakeIndexes);
        $this->assertContains('lures_category_idx', $lureIndexes);
    }
}
