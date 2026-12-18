<?php

namespace Tests\Feature;

use Database\Seeders\BadgeCatalogSeeder;
use Fishinglog\Models\Angler;
use Fishinglog\Models\Crew;
use Fishinglog\Models\Expedition;
use Fishinglog\Models\Lake;
use Fishinglog\Models\LakeDailyWeather;
use Fishinglog\Models\Record;
use Fishinglog\Models\User;
use Fishinglog\Services\BadgeEvaluatorService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DatabaseSchemaHardeningTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function telescope_is_excluded_from_backups_and_not_booted_outside_local(): void
    {
        $mysqlExcluded = config('database.connections.mysql.dump.exclude_tables', []);
        $mariadbExcluded = config('database.connections.mariadb.dump.exclude_tables', []);

        $this->assertContains('telescope_entries', $mysqlExcluded);
        $this->assertContains('telescope_entries_tags', $mysqlExcluded);
        $this->assertContains('telescope_monitoring', $mysqlExcluded);
        $this->assertContains('telescope_entries', $mariadbExcluded);

        // In APP_ENV=testing, TelescopeServiceProvider must not be registered
        $this->assertNull($this->app->getProvider(\Fishinglog\Providers\TelescopeServiceProvider::class));
    }

    #[Test]
    public function legacy_trip_id_column_is_dropped_and_date_window_badges_award_correctly(): void
    {
        $this->assertFalse(Schema::hasColumn('records', 'trip_id'));

        $this->seed(BadgeCatalogSeeder::class);

        $anglerOne = Angler::factory()->create();
        $anglerTwo = Angler::factory()->create();
        $lake = Lake::factory()->create();

        $tripOne = Expedition::factory()->create([
            'description' => 'Audit Trip One',
            'start' => '2026-06-10',
            'finish' => '2026-06-14',
        ]);
        $tripTwo = Expedition::factory()->create([
            'description' => 'Audit Trip Two',
            'start' => '2026-07-10',
            'finish' => '2026-07-14',
        ]);

        Crew::create(['expeditions_id' => $tripOne->id, 'anglers_id' => $anglerOne->id, 'joined' => '2026-06-10']);
        Crew::create(['expeditions_id' => $tripOne->id, 'anglers_id' => $anglerTwo->id, 'joined' => '2026-06-10']);
        Crew::create(['expeditions_id' => $tripTwo->id, 'anglers_id' => $anglerOne->id, 'joined' => '2026-07-10']);

        // Angler One catches 2 fish on Trip One (leads crew) and 0 fish on Trip Two (skunked)
        Record::factory()->count(2)->create([
            'anglers_id' => $anglerOne->id,
            'lakes_id' => $lake->id,
            'caught' => '2026-06-12',
        ]);
        Record::factory()->create([
            'anglers_id' => $anglerTwo->id,
            'lakes_id' => $lake->id,
            'caught' => '2026-06-12',
        ]);

        $evaluator = app(BadgeEvaluatorService::class);
        $awarded = $evaluator->evaluateAngler($anglerOne);

        // Date-window evaluation should award crew_rank_first and skunked_trip without records.trip_id
        $crewLeader = $awarded->first(fn ($ab) => $ab->badge?->rule_type === 'crew_rank_first');
        $skunked = $awarded->first(fn ($ab) => $ab->badge?->rule_type === 'skunked_trip');

        $this->assertNotNull($crewLeader);
        $this->assertSame($tripOne->id, $crewLeader->expedition_id);
        $this->assertNotNull($skunked);
        $this->assertSame($tripTwo->id, $skunked->expedition_id);
    }

    #[Test]
    public function referential_integrity_unique_constraints_prevent_duplicate_crews_and_user_links(): void
    {
        $expedition = Expedition::factory()->create();
        $angler = Angler::factory()->create();

        Crew::create([
            'expeditions_id' => $expedition->id,
            'anglers_id' => $angler->id,
            'joined' => '2026-08-01',
        ]);

        $this->expectException(QueryException::class);
        Crew::create([
            'expeditions_id' => $expedition->id,
            'anglers_id' => $angler->id,
            'joined' => '2026-08-02',
        ]);
    }

    #[Test]
    public function anglers_user_id_unique_constraint_enforces_one_to_one_linking(): void
    {
        $user = User::factory()->create();
        Angler::factory()->create(['user_id' => $user->id]);

        $this->expectException(QueryException::class);
        Angler::factory()->create(['user_id' => $user->id]);
    }

    #[Test]
    public function summary_weather_hydration_uses_precomputed_velocity_without_loading_hourly_json(): void
    {
        $lake = Lake::factory()->create();
        $angler = Angler::factory()->create();

        LakeDailyWeather::create([
            'lakes_id' => $lake->id,
            'date' => '2026-09-01',
            'air_temp_mean' => 64.5,
            'weather_condition' => 'Cloudy',
            'wind_speed_max' => 11.2,
            'window_pressure_delta' => -4.0,
            'pressure_velocity_3h' => -2.40,
            'pressure_trend' => 'falling',
            'hourly_telemetry' => [
                ['hour' => 18, 'pressure' => 1014.4],
                ['hour' => 21, 'pressure' => 1012.0],
            ],
        ]);

        $record = Record::factory()->create([
            'anglers_id' => $angler->id,
            'lakes_id' => $lake->id,
            'caught' => '2026-09-01',
        ]);

        Record::hydrateDailyWeatherForCollection(collect([$record]));

        $hydrated = $record->getRelation('dailyWeather');
        $this->assertInstanceOf(LakeDailyWeather::class, $hydrated);
        $this->assertArrayNotHasKey('hourly_telemetry', $hydrated->getAttributes());
        $this->assertSame(-2.4, $hydrated->pressure_velocity_3h);
        $this->assertSame('rapid_drop', $hydrated->tactical_feeding_advice['classification']);
    }

    #[Test]
    public function audit_indexes_fulltext_and_primary_keys_are_installed_and_redundant_indexes_removed(): void
    {
        $recordIndexes = array_column(Schema::getIndexes('records'), 'name');
        $crewIndexes = array_column(Schema::getIndexes('crews'), 'name');
        $notifIndexes = array_column(Schema::getIndexes('notifications'), 'name');
        $expIndexes = array_column(Schema::getIndexes('expeditions'), 'name');
        $journalIndexes = array_column(Schema::getIndexes('journal_entries'), 'name');
        $pwResetIndexes = array_column(Schema::getIndexes('password_resets'), 'name');

        // Added indexes
        $this->assertContains('records_deleted_caught_idx', $recordIndexes);
        $this->assertContains('crews_sync_status_idx', $crewIndexes);
        $this->assertContains('crews_expeditions_anglers_unique', $crewIndexes);
        $this->assertContains('notifications_notifiable_read_idx', $notifIndexes);
        $this->assertContains('expeditions_deleted_dates_idx', $expIndexes);
        $this->assertContains('journal_entries_search_ft', $journalIndexes);
        $this->assertContains('primary', array_map('strtolower', $pwResetIndexes));

        // Redundant indexes pruned
        $this->assertNotContains('records_caught_index', $recordIndexes);
        $this->assertNotContains('records_anglers_id_foreign', $recordIndexes);
        $this->assertNotContains('records_lakes_id_foreign', $recordIndexes);
        $this->assertNotContains('records_fish_breeds_id_foreign', $recordIndexes);
        $this->assertNotContains('notifications_notifiable_type_notifiable_id_index', $notifIndexes);

        // Restored foreign keys exist on core tables
        $fkTables = collect(DB::select(
            'SELECT DISTINCT TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL'
        ))->pluck('TABLE_NAME')->all();

        $this->assertContains('records', $fkTables);
        $this->assertContains('crews', $fkTables);
        $this->assertContains('fishing_rules', $fkTables);
        $this->assertContains('lake_daily_weather', $fkTables);
    }
}
