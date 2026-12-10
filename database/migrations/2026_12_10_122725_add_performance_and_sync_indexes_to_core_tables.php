<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Index definitions: [table => [indexName => [columns]]]
     *
     * @var array<string, array<string, array<int, string>>>
     */
    private array $indexes = [
        'records' => [
            'records_trip_id_idx' => ['trip_id'],
            'records_sync_status_idx' => ['sync_status'],
            'records_deleted_at_idx' => ['deleted_at'],
            'records_updated_at_idx' => ['updated_at'],
        ],
        'lakes' => [
            'lakes_lat_lng_idx' => ['latitude', 'longitude'],
            'lakes_sync_status_idx' => ['sync_status'],
            'lakes_deleted_at_idx' => ['deleted_at'],
            'lakes_updated_at_idx' => ['updated_at'],
        ],
        'lures' => [
            'lures_category_idx' => ['category'],
            'lures_brand_idx' => ['brand'],
            'lures_sync_status_idx' => ['sync_status'],
            'lures_updated_at_idx' => ['updated_at'],
        ],
        'anglers' => [
            'anglers_sync_status_idx' => ['sync_status'],
            'anglers_updated_at_idx' => ['updated_at'],
        ],
        'expeditions' => [
            'expeditions_sync_status_idx' => ['sync_status'],
            'expeditions_updated_at_idx' => ['updated_at'],
        ],
        'photos' => [
            'photos_sync_status_idx' => ['sync_status'],
            'photos_updated_at_idx' => ['updated_at'],
        ],
        'fish_breeds' => [
            'fish_breeds_sync_status_idx' => ['sync_status'],
            'fish_breeds_updated_at_idx' => ['updated_at'],
        ],
        'lake_daily_weather' => [
            'lake_daily_weather_sync_status_idx' => ['sync_status'],
            'lake_daily_weather_updated_at_idx' => ['updated_at'],
        ],
        'users' => [
            'users_sync_status_idx' => ['sync_status'],
            'users_updated_at_idx' => ['updated_at'],
        ],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->indexes as $tableName => $tableIndexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existingIndexNames = array_map(
                static fn (array $idx): string => (string) ($idx['name'] ?? ''),
                Schema::getIndexes($tableName)
            );

            foreach ($tableIndexes as $indexName => $columns) {
                if (in_array($indexName, $existingIndexNames, true)) {
                    continue;
                }

                $allColumnsExist = true;
                foreach ($columns as $column) {
                    if (!Schema::hasColumn($tableName, $column)) {
                        $allColumnsExist = false;
                        break;
                    }
                }

                if (!$allColumnsExist) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName): void {
                    $table->index($columns, $indexName);
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->indexes as $tableName => $tableIndexes) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $existingIndexNames = array_map(
                static fn (array $idx): string => (string) ($idx['name'] ?? ''),
                Schema::getIndexes($tableName)
            );

            foreach ($tableIndexes as $indexName => $columns) {
                if (!in_array($indexName, $existingIndexNames, true)) {
                    continue;
                }

                Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                    $table->dropIndex($indexName);
                });
            }
        }
    }
};
